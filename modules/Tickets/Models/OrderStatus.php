<?php

namespace Modules\Tickets\Models;

/**
 * Payment is simulated and succeeds in the transaction that creates the order,
 * so an order is never seen in any other state.
 */
enum OrderStatus: string
{
    case Paid = 'paid';
}
