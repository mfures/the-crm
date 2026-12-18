<?php

namespace Modules\Tickets\Http;

use App\Http\Controllers\Controller;
use Modules\Tickets\Models\Order;
use Modules\Tickets\PurchaseTickets;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, PurchaseTickets $purchase): OrderResource
    {
        $order = $purchase->handle(
            $request->integer('customer_id'),
            $request->integer('event_id'),
            $request->integer('quantity'),
        );

        return new OrderResource($order->load(['event', 'tickets', 'fiscalization']));
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['event', 'tickets', 'fiscalization']));
    }
}
