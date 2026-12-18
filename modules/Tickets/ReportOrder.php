<?php

namespace Modules\Tickets;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Tickets\Models\Fiscalization;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\Models\Order;
use Throwable;
use UnexpectedValueException;

/**
 * Reports one paid order to the fiscalization service.
 *
 * A timeout does not mean the report failed: the service may have recorded it. Every attempt
 * therefore sends the same idempotency key, and the service answers a repeated key with the
 * original confirmation number.
 */
class ReportOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * Longer than the HTTP timeout and shorter than the queue's retry_after (90 seconds).
     * Otherwise a second worker could pick up a job that is still running.
     */
    public int $timeout = 15;

    public function __construct(public readonly string $orderId) {}

    /**
     * Seconds to wait after each failed attempt.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function handle(): void
    {
        $fiscalization = Fiscalization::with('order')->where('order_id', $this->orderId)->firstOrFail();

        if ($fiscalization->status === FiscalizationStatus::Confirmed) {
            return;
        }

        // Counted before sending, so an attempt is not forgotten if the worker dies during the request.
        $fiscalization->increment('attempts');

        try {
            $confirmationNumber = $this->send($fiscalization->order);
        } catch (Throwable $e) {
            $fiscalization->update(['last_error' => $e->getMessage()]);

            throw $e; // The queue decides whether to try again.
        }

        $fiscalization->update([
            'status' => FiscalizationStatus::Confirmed,
            'confirmation_number' => $confirmationNumber,
            'last_error' => null,
        ]);
    }

    /**
     * Called by the queue after the last attempt.
     */
    public function failed(?Throwable $e): void
    {
        $updated = Fiscalization::where('order_id', $this->orderId)
            // Another job for the same order may have succeeded in the meantime.
            ->where('status', '!=', FiscalizationStatus::Confirmed)
            ->update(['status' => FiscalizationStatus::Failed, 'last_error' => $e?->getMessage()]);

        if ($updated > 0) {
            Log::error('Fiscalization failed after the last attempt.', [
                'order_id' => $this->orderId,
                'error' => $e?->getMessage(),
            ]);
        }
    }

    private function send(Order $order): string
    {
        $confirmationNumber = Http::baseUrl(config('tickets.fiscalization.url'))
            ->connectTimeout(config('tickets.fiscalization.connect_timeout'))
            ->timeout(config('tickets.fiscalization.timeout'))
            ->withHeader('Idempotency-Key', $order->id)
            ->post('/reports', [
                'order_id' => $order->id,
                'total_cents' => $order->total_cents,
                'paid_at' => $order->created_at->toIso8601String(),
            ])
            ->throw()
            ->json('confirmation_number');

        if (! is_string($confirmationNumber) || $confirmationNumber === '') {
            throw new UnexpectedValueException('The fiscalization service sent no confirmation number.');
        }

        return $confirmationNumber;
    }
}
