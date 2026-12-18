<?php

namespace Modules\Tickets\Console;

use Illuminate\Console\Command;
use Modules\Tickets\Models\Fiscalization;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\ReportOrder;

/**
 * For failed fiscalizations, once the cause is fixed. The job sends the order UUID as the
 * idempotency key again, so an order that was recorded after all is not reported twice.
 */
class RetryFiscalizations extends Command
{
    protected $signature = 'tickets:retry-fiscalizations {order? : UUID of one order. Without it, all failed ones are retried}';

    protected $description = 'Retry failed fiscalizations with the same idempotency key';

    public function handle(): int
    {
        $orderId = $this->argument('order');

        $orderIds = Fiscalization::where('status', FiscalizationStatus::Failed)
            ->when($orderId, fn ($query) => $query->where('order_id', $orderId))
            ->pluck('order_id');

        if ($orderId && $orderIds->isEmpty()) {
            $this->error("Order {$orderId} has no failed fiscalization.");

            return self::FAILURE;
        }

        foreach ($orderIds as $id) {
            // If the app dies before the dispatch, the record is pending and recovery finds it.
            Fiscalization::where('order_id', $id)
                ->where('status', FiscalizationStatus::Failed)
                ->update(['status' => FiscalizationStatus::Pending]);

            ReportOrder::dispatch($id);
        }

        $this->info("Retrying: {$orderIds->count()}");

        return self::SUCCESS;
    }
}
