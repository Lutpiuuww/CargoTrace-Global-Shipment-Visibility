<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('transport_mode', 10)->nullable()->index();
            $table->boolean('is_demo')->default(false)->index();
            $table->json('demo_route_points')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn(['transport_mode', 'is_demo', 'demo_route_points']);
        });
    }
};
