<?php

namespace Modules\Tickets\Console;

use Illuminate\Console\Command;
use Modules\Tickets\Models\Fiscalization;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\ReportOrder;
use RuntimeException;

/**
 * Finds pending records whose job was lost, for example because the app died
 * between committing the order and dispatching the job. Scheduled every minute.
 */
class RecoverFiscalizations extends Command
{
    protected $signature = 'tickets:recover-fiscalizations';

    protected $description = 'Dispatch a new job for pending fiscalizations whose job was lost';

    public function handle(): int
    {
        // Other drivers do not use the jobs table, so every waiting retry would look lost.
        // An exception, because it also reaches the log when the scheduler runs this command.
        if (config('queue.default') !== 'database') {
            throw new RuntimeException(sprintf(
                'tickets:recover-fiscalizations needs the "database" queue connection, but QUEUE_CONNECTION is "%s".',
                config('queue.default'),
            ));
        }

        $orderIds = Fiscalization::where('status', FiscalizationStatus::Pending)
            // Covers the short gap between committing the order and dispatching its job.
            ->where('updated_at', '<=', now()->subMinute())
            // A job keeps its row while it waits, runs, or the worker is down. No row means it is lost.
            ->whereNotExists(fn ($query) => $query
                ->from(config('queue.connections.database.table'))
                ->whereRaw("payload like concat('%', ticket_fiscalizations.order_id, '%')"))
            ->pluck('order_id');

        foreach ($orderIds as $orderId) {
            ReportOrder::dispatch($orderId);
        }

        $this->info("Recovered: {$orderIds->count()}");

        return self::SUCCESS;
    }
}
