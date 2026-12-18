<?php

namespace Modules\Tickets;

use App\Models\Customer;
use App\Profile\ProfileSection;
use Modules\Tickets\Http\OrderResource;
use Modules\Tickets\Models\Order;

class TicketsProfileSection implements ProfileSection
{
    public function key(): string
    {
        return 'tickets';
    }

    /**
     * All orders of the customer, newest first.
     *
     * @return array<mixed>
     */
    public function data(Customer $customer): array
    {
        $orders = Order::with(['event', 'tickets', 'fiscalization'])
            ->where('customer_id', $customer->id)
            ->latest()
            ->orderByDesc('id') // Orders from the same second. UUIDs from HasUuids are ordered by time.
            ->get();

        return OrderResource::collection($orders)->resolve();
    }
}
