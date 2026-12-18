<?php

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\Models\Order;
use Modules\Tickets\PurchaseTickets;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->purchase = fn (): Order => app(PurchaseTickets::class)->handle(
        Customer::factory()->create()->id,
        Event::factory()->create()->id,
        1,
    );

    $this->work = fn () => $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    $this->recover = fn () => $this->artisan('tickets:recover-fiscalizations')->assertSuccessful()->run();
});

test('a lost job is dispatched again, and only once', function () {
    Http::fake(['*/reports' => Http::response(['confirmation_number' => 'FISC-1'])]);
    $order = ($this->purchase)();
    DB::table('jobs')->delete();
    $this->travel(2)->minutes();

    ($this->recover)();
    ($this->recover)();
    $this->assertDatabaseCount('jobs', 1);

    ($this->work)();
    expect($order->fiscalization->refresh())->status->toBe(FiscalizationStatus::Confirmed);
});

test('a new record gets a minute for its job to be dispatched', function () {
    ($this->purchase)();
    DB::table('jobs')->delete();
    $this->travel(30)->seconds();

    ($this->recover)();

    $this->assertDatabaseEmpty('jobs');
});

test('jobs do not pile up while the worker is down', function () {
    ($this->purchase)();

    for ($hour = 0; $hour < 5; $hour++) {
        $this->travel(1)->hours();
        ($this->recover)();
    }

    $this->assertDatabaseCount('jobs', 1);
});

test('recovery leaves a waiting retry alone', function () {
    Http::fake(['*/reports' => Http::response(status: 500)]);
    ($this->purchase)();

    // After the fourth attempt the job waits for 120 seconds, longer than the minute recovery allows.
    foreach ([10, 30, 60, 90] as $seconds) {
        ($this->work)();
        $this->travel($seconds)->seconds();
    }

    Http::assertSentCount(4);
    ($this->recover)();

    $this->assertDatabaseCount('jobs', 1);
});

test('confirmed and failed records are not recovered', function (FiscalizationStatus $status) {
    ($this->purchase)()->fiscalization->update(['status' => $status]);
    DB::table('jobs')->delete();
    $this->travel(1)->hours();

    ($this->recover)();

    $this->assertDatabaseEmpty('jobs');
})->with([FiscalizationStatus::Confirmed, FiscalizationStatus::Failed]);

test('recovery refuses to run on another queue connection', function () {
    ($this->purchase)();
    DB::table('jobs')->delete();
    $this->travel(1)->hours();
    config(['queue.default' => 'redis']);

    expect(fn () => $this->artisan('tickets:recover-fiscalizations')->run())
        ->toThrow(RuntimeException::class, 'needs the "database" queue connection, but QUEUE_CONNECTION is "redis"');

    $this->assertDatabaseEmpty('jobs');
});

test('a manual retry reports a failed order with the same idempotency key', function () {
    Http::fake(['*/reports' => Http::response(['confirmation_number' => 'FISC-1'])]);
    $order = ($this->purchase)();
    $other = ($this->purchase)();
    DB::table('jobs')->delete();

    foreach ([$order, $other] as $failed) {
        $failed->fiscalization->forceFill(['status' => FiscalizationStatus::Failed, 'attempts' => 5])->save();
    }

    $this->artisan('tickets:retry-fiscalizations', ['order' => $order->id])->assertSuccessful()->run();
    $this->assertDatabaseCount('jobs', 1);
    ($this->work)();

    Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', $order->id));
    expect($order->fiscalization->refresh())->status->toBe(FiscalizationStatus::Confirmed)->attempts->toBe(6)
        ->and($other->fiscalization->refresh())->status->toBe(FiscalizationStatus::Failed);

    // Without an order it takes all failed ones.
    $this->artisan('tickets:retry-fiscalizations')->assertSuccessful()->run();
    ($this->work)();

    expect($other->fiscalization->refresh())->status->toBe(FiscalizationStatus::Confirmed);
});

test('a manual retry refuses an order that has not failed', function () {
    $order = ($this->purchase)();

    $this->artisan('tickets:retry-fiscalizations', ['order' => $order->id])->assertFailed()->run();

    $this->assertDatabaseCount('jobs', 1); // Only the one from the purchase.
});
