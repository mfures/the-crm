<?php

use Illuminate\Support\Facades\Route;
use Modules\Tickets\Http\EventController;
use Modules\Tickets\Http\OrderController;

// The service provider adds the api/tickets prefix and requires a token.
Route::get('events', [EventController::class, 'index']);
Route::get('events/{event}', [EventController::class, 'show']);

Route::post('orders', [OrderController::class, 'store']);
Route::get('orders/{order}', [OrderController::class, 'show']);
