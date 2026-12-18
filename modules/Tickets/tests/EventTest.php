<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Tickets\Models\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

test('events are listed by start time with the number of tickets remaining', function () {
    Event::factory()->create(['name' => 'Later', 'starts_at' => now()->addMonths(2)]);
    Event::factory()->create(['name' => 'Sooner', 'capacity' => 10, 'sold' => 7]);

    $this->getJson('/api/tickets/events')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Sooner', 'Later'])
        ->assertJsonPath('data.*.remaining', [3, 100]);
});

test('an event can be viewed', function () {
    $event = Event::factory()->create(['price_cents' => 1999, 'capacity' => 10, 'sold' => 4]);

    $this->getJson("/api/tickets/events/{$event->id}")->assertOk()->assertExactJson(['data' => [
        'id' => $event->id,
        'name' => $event->name,
        'starts_at' => $event->starts_at->toJSON(),
        'price_cents' => 1999,
        'capacity' => 10,
        'remaining' => 6,
    ]]);
});

test('an unknown event returns 404', function () {
    $this->getJson('/api/tickets/events/999999')->assertNotFound();
});
