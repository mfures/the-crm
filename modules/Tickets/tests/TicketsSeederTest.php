<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\Order;
use Modules\Tickets\Models\Ticket;

uses(RefreshDatabase::class);

test('seeding twice adds nothing the second time', function () {
    $counts = fn () => [Event::count(), Order::count(), Ticket::count()];

    $this->seed(DatabaseSeeder::class);
    $first = $counts();
    $this->seed(DatabaseSeeder::class);

    expect($first)->toBe([5, 6, 17])->and($counts())->toBe($first);
});

test('sold matches the real number of tickets, with one event almost and one fully sold out', function () {
    $this->seed(DatabaseSeeder::class);

    $events = Event::all();

    foreach ($events as $event) {
        $tickets = Ticket::whereIn('order_id', Order::where('event_id', $event->id)->select('id'))->count();

        expect($event->sold)->toBe($tickets, $event->name);
    }

    expect($events->filter(fn (Event $event) => $event->remaining() === 1))->toHaveCount(1)
        ->and($events->filter(fn (Event $event) => $event->remaining() === 0))->toHaveCount(1);
});
