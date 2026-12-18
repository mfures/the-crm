<?php

namespace Modules\Tickets\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Tickets\Models\Event;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'starts_at' => $this->starts_at,
            'price_cents' => $this->price_cents,
            'capacity' => $this->capacity,
            'remaining' => $this->remaining(),
        ];
    }
}
