<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;
use Modules\Tickets\PurchaseTickets;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
    $this->customer = Customer::factory()->create();
    $this->purchase = app(PurchaseTickets::class);
});

test('the profile shows only this customer\'s orders, newest first, with event and tickets', function () {
    $concert = Event::factory()->create(['name' => 'Concert']);
    $play = Event::factory()->create(['name' => 'Play']);

    $older = $this->purchase->handle($this->customer->id, $concert->id, 2);
    $newer = $this->purchase->handle($this->customer->id, $play->id, 1);
    $this->purchase->handle(Customer::factory()->create()->id, $play->id, 1);

    $this->getJson("/api/customers/{$this->customer->id}")
        ->assertOk()
        ->assertJsonPath('data.modules.tickets.*.id', [$newer->id, $older->id])
        ->assertJsonPath('data.modules.tickets.*.event.name', ['Play', 'Concert'])
        ->assertJsonPath('data.modules.tickets.*.fiscalization.status', ['pending', 'pending'])
        ->assertJsonPath('data.modules.tickets.0.tickets.*.code', $newer->tickets->pluck('code')->all())
        ->assertJsonPath('data.modules.tickets.1.tickets.*.code', $older->tickets->pluck('code')->all());
});

test('a customer without orders has an empty section', function () {
    $this->getJson("/api/customers/{$this->customer->id}")->assertOk()->assertJsonPath('data.modules.tickets', []);
});

test('the number of queries does not grow with the number of orders', function () {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson("/api/customers/{$this->customer->id}")->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $this->purchase->handle($this->customer->id, Event::factory()->create()->id, 2);
    $withOneOrder = $countQueries();

    foreach (Event::factory()->count(4)->create() as $event) {
        $this->purchase->handle($this->customer->id, $event->id, 2);
    }

    expect($withOneOrder)->toBeGreaterThan(0)
        ->and($countQueries())->toBe($withOneOrder);
});
