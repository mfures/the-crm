<?php

namespace Modules\Tickets\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "attempts" counts every report we tried to send, including those after a manual retry.
 *
 * @property int $id
 * @property string $order_id
 * @property FiscalizationStatus $status
 * @property int $attempts
 * @property string|null $confirmation_number
 * @property string|null $last_error
 * @property Order $order
 */
#[Table('ticket_fiscalizations')]
#[Fillable(['status', 'confirmation_number', 'last_error'])]
class Fiscalization extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => FiscalizationStatus::class];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
