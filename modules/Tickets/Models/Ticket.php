<?php

namespace Modules\Tickets\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_id
 * @property string $code
 */
#[Fillable(['code'])]
class Ticket extends Model
{
    //
}
