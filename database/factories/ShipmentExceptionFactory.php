<?php

namespace Database\Factories;

use App\Models\ShipmentException;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShipmentException> */
class ShipmentExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => \App\Models\Shipment::factory(),
            'created_by' => \App\Models\User::factory()->state(['role' => \App\Enums\UserRole::LOGISTICS_OPERATOR]),
            'type' => \App\Enums\ExceptionType::CUSTOMS_HOLD,
            'severity' => 'MEDIUM',
            'status' => \App\Enums\ExceptionStatus::OPEN,
            'description' => 'Cargo awaiting customs clearance.',
            'detected_at' => now(),
        ];
    }
}

