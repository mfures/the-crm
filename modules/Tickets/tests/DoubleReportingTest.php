<?php

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Tickets\Models\Event;
use Modules\Tickets\Models\FiscalizationStatus;
use Modules\Tickets\PurchaseTickets;
use Psr\Http\Message\RequestInterface;

uses(RefreshDatabase::class);

/*
 * The only test that makes real HTTP requests. It needs the fiscalization-mock service from compose.yaml.
 */
test('an order whose first report timed out after being recorded is not reported twice', function () {
    $url = config('tickets.fiscalization.url');
    Http::allowStrayRequests(["{$url}/*"]);
    config(['tickets.fiscalization.timeout' => 1]); // The mock answers a slow request after 8 seconds.

    // The header is added here, from outside. The module does not know that the mock has modes.
    $mode = 'slow';
    Http::globalRequestMiddleware(function (RequestInterface $request) use (&$mode) {
        return $request->withHeader('X-Mock-Mode', $mode);
    });

    // Searched by order ID, not by key. A second report under another key must not go unnoticed.
    $reports = fn (string $orderId) => Http::get("{$url}/reports")->throw()->collect('reports')
        ->where('report.order_id', $orderId)
        ->values();

    $order = app(PurchaseTickets::class)->handle(
        Customer::factory()->create()->id,
        Event::factory()->create()->id,
        1,
    );

    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();

    // We saw a timeout, but the service has the report.
    expect($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Pending)
        ->last_error->toContain('timed out')
        ->and($reports($order->id))->toHaveCount(1);

    $mode = 'success';
    $this->travel(11)->seconds();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();

    expect($reports($order->id))->toHaveCount(1)
        ->and($order->fiscalization->refresh())
        ->status->toBe(FiscalizationStatus::Confirmed)
        ->attempts->toBe(2)
        ->confirmation_number->toBe($reports($order->id)[0]['confirmation_number']);
});
