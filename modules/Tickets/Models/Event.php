<?php

namespace Modules\Tickets\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Tickets\Database\Factories\EventFactory;

/**
 * "sold" is not fillable. Only PurchaseTickets changes it.
 *
 * @property int $id
 * @property string $name
 * @property Carbon $starts_at
 * @property int $price_cents
 * @property int $capacity
 * @property int $sold
 */
#[Table('ticket_events')]
#[Fillable(['name', 'starts_at', 'price_cents', 'capacity'])]
#[UseFactory(EventFactory::class)]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function remaining(): int
    {
        return $this->capacity - $this->sold;
    }
}
