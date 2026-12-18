<?php

namespace Modules\Tickets\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Tickets\Models\Order;

/**
 * Expects the event, tickets and fiscalization to be loaded.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'status' => $this->status,
            'quantity' => $this->quantity,
            'unit_price_cents' => $this->unit_price_cents,
            'total_cents' => $this->total_cents,
            'created_at' => $this->created_at,
            'event' => new EventResource($this->event),
            'tickets' => $this->tickets->map->only(['id', 'code']),
            'fiscalization' => $this->fiscalization->only(['status', 'attempts', 'confirmation_number']),
        ];
    }
}
