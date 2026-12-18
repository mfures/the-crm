<?php

/*
 * One buyer in LastTicketTest, as a separate PHP process:
 *
 *     php purchase-worker.php <customer id> <event id> <gate file>
 *
 * It gets everything slow out of the way, says it is ready, and waits until the test
 * unlocks the gate file, so that all buyers try to buy at the same moment.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Modules\Tickets\PurchaseTickets;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$purchase = $app->make(PurchaseTickets::class);

if (DB::scalar('select database()') !== 'testing') {
    throw new RuntimeException('This script may only buy tickets in the testing database.');
}

$gate = fopen($argv[3], 'r');

echo "ready\n";
flock($gate, LOCK_SH); // Shared, so the buyers do not wait for each other.

try {
    $purchase->handle((int) $argv[1], (int) $argv[2], 1);
    echo "bought\n";
} catch (ConflictHttpException) {
    echo "conflict\n";
}
