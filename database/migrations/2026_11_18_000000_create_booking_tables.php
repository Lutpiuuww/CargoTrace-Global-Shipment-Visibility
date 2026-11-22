<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('origin_location_id')->constrained('locations');
            $table->foreignId('destination_location_id')->constrained('locations');
            $table->string('transport_mode', 4);
            $table->string('service', 80);
            $table->unsignedInteger('base_idr');
            $table->unsignedInteger('per_kg_idr');
            $table->unsignedInteger('volumetric_divisor')->default(5000);
            $table->unsignedInteger('packing_idr')->default(25000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('shipment_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('quote_token')->unique();
            $table->string('number')->unique();
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('booking_rate_id')->constrained('booking_rates');
            $table->foreignId('shipment_id')->nullable()->unique()->constrained('shipments');
            $table->json('details');
            $table->json('quote');
            $table->unsignedBigInteger('total_idr');
            $table->string('payment_status', 16)->default('PENDING');
            $table->timestamp('payment_due_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });
        Schema::create('simulated_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_order_id')->constrained('shipment_orders');
            $table->uuid('idempotency_key')->unique();
            $table->string('method', 24);
            $table->string('status', 16);
            $table->unsignedBigInteger('amount_idr');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulated_payments');
        Schema::dropIfExists('shipment_orders');
        Schema::dropIfExists('booking_rates');
    }
};
