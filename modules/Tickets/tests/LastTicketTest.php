<?php

use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\Order;
use Modules\Tickets\Models\Ticket;
use Symfony\Component\Process\Process;

// Not RefreshDatabase: it keeps the data in an open transaction that other processes cannot see.
uses(DatabaseTruncation::class);

afterEach(function () {
    // The trait only cleans up before a test. The tests that run next expect an empty database.
    $this->truncateTablesForAllConnections();
});

test('the last ticket is sold only once when parallel processes want it', function () {
    $customer = Customer::factory()->create();
    $event = Event::factory()->create(['capacity' => 1]);

    // Holding this lock keeps the buyers waiting. Releasing it lets all of them go at once.
    $gate = tmpfile();
    flock($gate, LOCK_EX);
    $gatePath = stream_get_meta_data($gate)['uri'];

    $buyers = [];

    for ($i = 0; $i < 5; $i++) {
        $buyers[] = $buyer = new Process(
            [PHP_BINARY, __DIR__.'/purchase-worker.php', $customer->id, $event->id, $gatePath],
            env: ['APP_ENV' => 'testing', 'DB_DATABASE' => 'testing'],
            timeout: 30,
        );
        $buyer->start();
    }

    foreach ($buyers as $buyer) {
        $buyer->waitUntil(fn (string $type, string $output) => str_contains($output, 'ready'));
    }

    flock($gate, LOCK_UN);

    $results = [];

    foreach ($buyers as $buyer) {
        $buyer->wait();

        expect($buyer->getExitCode())->toBe(0, $buyer->getOutput().$buyer->getErrorOutput());
        $results[] = trim(str_replace('ready', '', $buyer->getOutput()));
    }

    sort($results);

    expect($results)->toBe(['bought', 'conflict', 'conflict', 'conflict', 'conflict'])
        ->and($event->refresh()->sold)->toBe(1)
        ->and(Order::count())->toBe(1)
        ->and(Ticket::count())->toBe(1);
});
