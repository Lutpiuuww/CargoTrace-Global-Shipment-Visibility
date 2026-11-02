<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('vehicle_name', 120)->nullable();
            $table->string('vehicle_identifier', 60)->nullable();
            $table->string('weather_condition', 120)->nullable();
            $table->decimal('weather_temp_c', 4, 1)->nullable();
            $table->text('weather_impact')->nullable();
            $table->unsignedInteger('speed_kmh')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn([
                'vehicle_name',
                'vehicle_identifier',
                'weather_condition',
                'weather_temp_c',
                'weather_impact',
                'speed_kmh',
            ]);
        });
    }
};
