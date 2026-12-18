<?php

namespace Modules\Tickets\Models;

/**
 * Separate from the order status: a paid order whose fiscalization failed is still paid.
 */
enum FiscalizationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
}
