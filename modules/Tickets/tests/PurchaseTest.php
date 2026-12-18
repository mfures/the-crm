<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\Order;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
    $this->customer = Customer::factory()->create();

    $this->buy = fn (Event $event, int $quantity) => $this->postJson('/api/tickets/orders', [
        'customer_id' => $this->customer->id,
        'event_id' => $event->id,
        'quantity' => $quantity,
    ]);
});

test('a purchase creates a paid order with one ticket per seat', function () {
    $event = Event::factory()->create(['price_cents' => 1250, 'capacity' => 10, 'sold' => 2]);

    $response = ($this->buy)($event, 3)
        ->assertCreated()
        ->assertJsonPath('data.customer_id', $this->customer->id)
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.quantity', 3)
        ->assertJsonPath('data.unit_price_cents', 1250)
        ->assertJsonPath('data.total_cents', 3750)
        ->assertJsonPath('data.event.id', $event->id)
        ->assertJsonPath('data.event.remaining', 5)
        ->assertJsonCount(3, 'data.tickets');

    expect(array_unique($response->json('data.tickets.*.code')))->toHaveCount(3)
        ->and($event->refresh()->sold)->toBe(5)
        ->and(Order::sole()->tickets()->count())->toBe(3);

    // The same order can be read back by its UUID.
    $this->getJson("/api/tickets/orders/{$response->json('data.id')}")
        ->assertOk()
        ->assertExactJson($response->json());
});

test('all remaining tickets can be bought at once', function () {
    $event = Event::factory()->create(['capacity' => 10, 'sold' => 6]);

    ($this->buy)($event, 4)->assertCreated()->assertJsonPath('data.event.remaining', 0);
});

test('a purchase that does not fit returns 409 and saves nothing', function (int $sold, int $quantity) {
    $event = Event::factory()->create(['capacity' => 10, 'sold' => $sold]);

    ($this->buy)($event, $quantity)
        ->assertConflict()
        ->assertJsonPath('message', 'Not enough tickets left.');

    expect($event->refresh()->sold)->toBe($sold);
    $this->assertDatabaseEmpty('ticket_orders');
    $this->assertDatabaseEmpty('tickets');
    $this->assertDatabaseEmpty('ticket_fiscalizations');
    $this->assertDatabaseEmpty('jobs');
})->with([
    'sold out' => [10, 1],
    'more than what remains' => [8, 3],
]);

test('tickets cannot be bought once the event has started', function (int $sold) {
    $this->freezeSecond();
    $event = Event::factory()->create(['starts_at' => now(), 'capacity' => 10, 'sold' => $sold]);

    ($this->buy)($event, 1)->assertUnprocessable()->assertOnlyJsonValidationErrors('event_id');

    expect($event->refresh()->sold)->toBe($sold);
    $this->assertDatabaseEmpty('ticket_orders');
})->with(['tickets left' => 0, 'sold out' => 10]);

test('invalid input is rejected', function (array $input, array $errors) {
    $event = Event::factory()->create();
    $valid = ['customer_id' => $this->customer->id, 'event_id' => $event->id, 'quantity' => 1];

    $this->postJson('/api/tickets/orders', [...$valid, ...$input])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($errors);

    $this->assertDatabaseEmpty('ticket_orders');
})->with([
    'nothing' => [
        ['customer_id' => null, 'event_id' => null, 'quantity' => null],
        ['customer_id', 'event_id', 'quantity'],
    ],
    'unknown customer and event' => [['customer_id' => 999999, 'event_id' => 999999], ['customer_id', 'event_id']],
    'wrong types' => [
        ['customer_id' => [1], 'event_id' => 'abc', 'quantity' => 1.5],
        ['customer_id', 'event_id', 'quantity'],
    ],
    'quantity of zero' => [['quantity' => 0], ['quantity']],
    'quantity above 10' => [['quantity' => 11], ['quantity']],
]);

test('a later price change does not affect an existing order', function () {
    $event = Event::factory()->create(['price_cents' => 1000]);
    $orderId = ($this->buy)($event, 2)->assertCreated()->json('data.id');

    $event->update(['price_cents' => 9900]);

    $this->getJson("/api/tickets/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.unit_price_cents', 1000)
        ->assertJsonPath('data.total_cents', 2000)
        ->assertJsonPath('data.event.price_cents', 9900);
});

test('an unknown or malformed order UUID returns 404', function (string $id) {
    $this->getJson("/api/tickets/orders/{$id}")->assertNotFound();
})->with(['unknown' => '0193d5a0-0000-7000-8000-000000000000', 'malformed' => 'not-a-uuid']);

test('a purchase without a token is rejected and saves nothing', function () {
    $event = Event::factory()->create();
    Auth::forgetGuards();

    ($this->buy)($event, 1)->assertUnauthorized();

    expect($event->refresh()->sold)->toBe(0);
    $this->assertDatabaseEmpty('ticket_orders');
});
