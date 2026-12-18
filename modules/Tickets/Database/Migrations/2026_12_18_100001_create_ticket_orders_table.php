<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('event_id')->constrained('ticket_events');
            $table->unsignedTinyInteger('quantity');
            // Copied from the event, so a later price change does not affect this order.
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedBigInteger('total_cents');
            $table->string('status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_orders');
    }
};
