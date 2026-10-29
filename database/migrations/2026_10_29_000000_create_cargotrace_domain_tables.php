<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('code')->unique(); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('locations', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('city'); $table->string('country'); $table->string('country_code', 2); $table->decimal('latitude', 10, 7); $table->decimal('longitude', 10, 7); $table->string('timezone'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->unique(['name', 'country_code']);
        });
        Schema::create('shipments', function (Blueprint $table) {
            $table->id(); $table->string('shipment_number')->unique();
            $table->foreignId('customer_id')->constrained('users'); $table->foreignId('carrier_id')->constrained();
            $table->foreignId('origin_location_id')->constrained('locations'); $table->foreignId('destination_location_id')->constrained('locations');
            $table->string('cargo_type'); $table->decimal('weight', 12, 2)->nullable(); $table->decimal('volume', 12, 2)->nullable();
            $table->dateTime('expected_departure_at'); $table->dateTime('expected_arrival_at'); $table->dateTime('eta_at')->nullable(); $table->string('status')->index(); $table->timestamps();
            $table->index(['customer_id', 'status']); $table->index('expected_arrival_at');
        });
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->string('description'); $table->unsignedInteger('quantity'); $table->string('unit')->nullable(); $table->decimal('declared_value', 14, 2)->nullable(); $table->string('sku')->nullable(); $table->timestamps();
        });
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->foreignId('created_by')->constrained('users'); $table->string('event_type'); $table->dateTime('occurred_at')->index(); $table->foreignId('location_id')->nullable()->constrained('locations'); $table->decimal('latitude', 10, 7)->nullable(); $table->decimal('longitude', 10, 7)->nullable(); $table->text('description')->nullable(); $table->boolean('is_exception')->default(false); $table->timestamps(); $table->index(['shipment_id', 'occurred_at']);
        });
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->foreignId('created_by')->constrained('users'); $table->foreignId('resolved_by')->nullable()->constrained('users'); $table->string('type'); $table->string('severity'); $table->string('status')->index(); $table->text('description'); $table->dateTime('detected_at'); $table->dateTime('resolved_at')->nullable(); $table->timestamps(); $table->index(['shipment_id', 'status']);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete(); $table->string('type'); $table->string('title'); $table->text('message'); $table->dateTime('read_at')->nullable(); $table->timestamps(); $table->index(['user_id', 'read_at']);
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('action'); $table->string('auditable_type'); $table->unsignedBigInteger('auditable_id'); $table->json('before_data')->nullable(); $table->json('after_data')->nullable(); $table->ipAddress('ip_address')->nullable(); $table->timestamp('created_at')->useCurrent(); $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs'); Schema::dropIfExists('notifications'); Schema::dropIfExists('shipment_exceptions'); Schema::dropIfExists('tracking_events'); Schema::dropIfExists('shipment_items'); Schema::dropIfExists('shipments'); Schema::dropIfExists('locations'); Schema::dropIfExists('carriers');
    }
};
