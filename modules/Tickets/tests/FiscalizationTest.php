<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\Models\Order;
use Modules\Tickets\PurchaseTickets;
use Modules\Tickets\ReportOrder;

uses(RefreshDatabase::class);

/*
 * These tests use the real database queue. Queue::fake() would record a job even when
 * the transaction that dispatched it is rolled back.
 */
beforeEach(function () {
    $this->purchase = fn (): Order => app(PurchaseTickets::class)->handle(
        Customer::factory()->create()->id,
        Event::factory()->create()->id,
        1,
    );

    $this->work = fn () => $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
});

test('a purchase returns without calling the service, with fiscalization pending', function () {
    Http::fake();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/tickets/orders', [
        'customer_id' => Customer::factory()->create()->id,
        'event_id' => Event::factory()->create()->id,
        'quantity' => 1,
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.fiscalization', [
            'status' => 'pending',
            'attempts' => 0,
            'confirmation_number' => null,
        ]);

    Http::assertNothingSent();
    $this->assertDatabaseCount('jobs', 1);
});

test('the job reports the order and stores the confirmation number', function () {
    Http::fake(['*/reports' => Http::response(['confirmation_number' => 'FISC-1'])]);
    $order = ($this->purchase)();

    ($this->work)();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', $order->id)
        && $request['order_id'] === $order->id
        && $request['total_cents'] === $order->total_cents);

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/tickets/orders/{$order->id}")->assertOk()->assertJsonPath('data.fiscalization', [
        'status' => 'confirmed',
        'attempts' => 1,
        'confirmation_number' => 'FISC-1',
    ]);
    $this->assertDatabaseEmpty('jobs');
});

test('an error is retried after the backoff, with the same idempotency key', function () {
    Http::fakeSequence()->pushStatus(500)->push(['confirmation_number' => 'FISC-1']);
    $order = ($this->purchase)();

    ($this->work)();
    expect($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Pending)
        ->last_error->toContain('500');

    // Too early: the first backoff is 10 seconds.
    $this->travel(5)->seconds();
    ($this->work)();
    Http::assertSentCount(1);

    $this->travel(6)->seconds();
    ($this->work)();

    expect($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Confirmed)
        ->attempts->toBe(2)
        ->confirmation_number->toBe('FISC-1')
        ->last_error->toBeNull();

    $keys = Http::recorded()->map(fn (array $pair) => $pair[0]->header('Idempotency-Key')[0]);
    expect($keys->all())->toBe([$order->id, $order->id]);
});

test('an answer without a confirmation number counts as a failed attempt', function () {
    Http::fake(['*/reports' => Http::response([])]);
    $order = ($this->purchase)();

    ($this->work)();

    expect($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Pending)
        ->last_error->toContain('no confirmation number');
});

test('it gives up after 5 attempts, logs the order ID, and the order stays paid', function () {
    Http::fake(['*/reports' => Http::response(status: 500)]);
    Log::spy();
    $order = ($this->purchase)();

    foreach ([10, 30, 60, 120, 3600] as $attempt => $backoff) {
        ($this->work)();
        Http::assertSentCount($attempt + 1);
        $this->travel($backoff)->seconds();
    }

    ($this->work)(); // Nothing is left to do.

    Http::assertSentCount(5);
    $this->assertDatabaseEmpty('jobs');
    expect($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Failed)
        ->attempts->toBe(5)
        ->last_error->toContain('500')
        ->and($order->refresh()->status->value)->toBe('paid');

    Log::shouldHaveReceived('error')
        ->withArgs(fn ($message, $context = []) => ($context['order_id'] ?? null) === $order->id)
        ->once();
});

test('an order that is already confirmed is not reported again', function () {
    Http::fake();
    $order = ($this->purchase)();
    $order->fiscalization->update(['status' => FiscalizationStatus::Confirmed, 'confirmation_number' => 'FISC-1']);

    ($this->work)();

    Http::assertNothingSent();
    expect($order->fiscalization->refresh())->attempts->toBe(0)->confirmation_number->toBe('FISC-1');
    $this->assertDatabaseEmpty('jobs');
});

test('a job that gives up does not overwrite a confirmation', function () {
    $order = ($this->purchase)();
    $order->fiscalization->update(['status' => FiscalizationStatus::Confirmed, 'confirmation_number' => 'FISC-1']);

    (new ReportOrder($order->id))->failed(new RuntimeException('late'));

    expect($order->fiscalization->refresh())->status->toBe(FiscalizationStatus::Confirmed)->last_error->toBeNull();
});

test('the job waits for the outermost transaction', function () {
    DB::transaction(function () {
        ($this->purchase)();

        $this->assertDatabaseEmpty('jobs');
    });

    $this->assertDatabaseCount('jobs', 1);
});

test('a rollback of the outermost transaction dispatches nothing', function () {
    DB::beginTransaction();
    ($this->purchase)();
    DB::rollBack();

    $this->assertDatabaseEmpty('jobs');
    $this->assertDatabaseEmpty('ticket_orders');
    $this->assertDatabaseEmpty('ticket_fiscalizations');
});

test('the timeouts leave room for each other', function () {
    $job = new ReportOrder('any');

    expect($job->timeout)->toBeGreaterThan(config('tickets.fiscalization.timeout'))
        ->and(config('queue.connections.database.retry_after'))->toBeGreaterThan($job->timeout);
});
