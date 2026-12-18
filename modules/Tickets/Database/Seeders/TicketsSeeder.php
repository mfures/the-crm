<?php

namespace Modules\Tickets\Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Tickets\Models\Event;
use Modules\Tickets\PurchaseTickets;

/**
 * Needs the customers from the core seeder, which DatabaseSeeder runs first.
 */
class TicketsSeeder extends Seeder
{
    public function run(PurchaseTickets $purchase): void
    {
        // Each order is a customer email and a quantity.
        $this->event($purchase, 'Summer Music Festival', now()->addMonths(6), 4500, 500, [
            ['ana.horvat@example.com', 2],
            ['marko.kovacevic@example.com', 4],
        ]);
        $this->event($purchase, 'Laravel Conference', now()->addMonths(3), 12000, 150, [
            ['ana.horvat@example.com', 1],
        ]);
        $this->event($purchase, 'Chamber Concert (one ticket left)', now()->addMonth(), 3000, 5, [
            ['ivana.babic@example.com', 4],
        ]);
        $this->event($purchase, 'Stand-up Night (sold out)', now()->addWeeks(2), 1500, 6, [
            ['luka.maric@example.com', 2],
            ['petra.juric@example.com', 4],
        ]);
        $this->event($purchase, 'Opening Gala (already started)', now()->subWeek(), 8000, 50, []);
    }

    /**
     * Orders are added only together with a new event, so seeding again changes nothing.
     * They go through a real purchase, so "sold" always matches the tickets.
     *
     * @param  list<array{string, int}>  $orders
     */
    private function event(
        PurchaseTickets $purchase,
        string $name,
        Carbon $startsAt,
        int $priceCents,
        int $capacity,
        array $orders,
    ): void {
        // Without the transaction, a failed order would leave an event that the next run skips.
        DB::transaction(function () use ($purchase, $name, $startsAt, $priceCents, $capacity, $orders) {
            $event = Event::firstOrCreate(['name' => $name], [
                'starts_at' => $startsAt,
                'price_cents' => $priceCents,
                'capacity' => $capacity,
            ]);

            if (! $event->wasRecentlyCreated) {
                return;
            }

            foreach ($orders as [$email, $quantity]) {
                $customer = Customer::where('email', $email)->firstOrFail();

                $purchase->handle($customer->id, $event->id, $quantity);
            }
        });
    }
}
