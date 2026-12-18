<?php

namespace Modules\Tickets;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\Models\Order;
use Modules\Tickets\Models\OrderStatus;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PurchaseTickets
{
    /**
     * @throws ConflictHttpException when there are not enough tickets
     * @throws ValidationException when the event has already started
     */
    public function handle(int $customerId, int $eventId, int $quantity): Order
    {
        return DB::transaction(function () use ($customerId, $eventId, $quantity) {
            // The check and the change are one statement, so two buyers cannot both take the last ticket.
            // It comes first because it also locks the event row until commit: other buyers of this
            // event wait here, and the price read below cannot change before the order is saved.
            $reserved = Event::whereKey($eventId)
                ->where('starts_at', '>', now())
                ->whereRaw('sold + ? <= capacity', [$quantity])
                ->increment('sold', $quantity);

            $event = Event::findOrFail($eventId);

            if ($reserved === 0) {
                $this->fail($event);
            }

            // Payment is simulated and always succeeds, so the order is created as paid.
            $order = Order::create([
                'customer_id' => $customerId,
                'event_id' => $event->id,
                'quantity' => $quantity,
                'unit_price_cents' => $event->price_cents,
                'total_cents' => $event->price_cents * $quantity,
                'status' => OrderStatus::Paid,
            ]);

            for ($i = 0; $i < $quantity; $i++) {
                // Random, so a code cannot be guessed from another one.
                $order->tickets()->create(['code' => Str::upper(Str::random(16))]);
            }

            $order->fiscalization()->create(['status' => FiscalizationStatus::Pending]);

            // Waits for the outermost transaction, which may belong to the caller. A rollback sends nothing.
            ReportOrder::dispatch($order->id)->afterCommit();

            return $order;
        });
    }

    /**
     * Explains why no tickets were reserved. An event that has started is reported as such, even if it is sold out.
     */
    private function fail(Event $event): never
    {
        if ($event->starts_at <= now()) {
            throw ValidationException::withMessages(['event_id' => 'The event has already started.']);
        }

        throw new ConflictHttpException('Not enough tickets left.');
    }
}
