<?php

namespace Modules\Tickets\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $customer_id
 * @property int $event_id
 * @property int $quantity
 * @property int $unit_price_cents
 * @property int $total_cents
 * @property OrderStatus $status
 * @property Carbon $created_at
 * @property Fiscalization $fiscalization Created together with the order, so it is never missing.
 */
#[Table('ticket_orders')]
#[Fillable(['customer_id', 'event_id', 'quantity', 'unit_price_cents', 'total_cents', 'status'])]
class Order extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasOne<Fiscalization, $this>
     */
    public function fiscalization(): HasOne
    {
        return $this->hasOne(Fiscalization::class);
    }
}
