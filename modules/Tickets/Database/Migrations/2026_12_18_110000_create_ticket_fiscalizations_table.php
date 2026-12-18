<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_fiscalizations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->unique()->constrained('ticket_orders');
            $table->string('status')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('confirmation_number')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_fiscalizations');
    }
};
