<?php

namespace Database\Factories;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_number' => fake()->unique()->bothify('CT-TEST-########'),
            'customer_id' => \App\Models\User::factory()->state(['role' => \App\Enums\UserRole::CUSTOMER]),
            'carrier_id' => \App\Models\Carrier::factory(),
            'origin_location_id' => \App\Models\Location::factory(),
            'destination_location_id' => \App\Models\Location::factory(),
            'cargo_type' => 'Electronic components',
            'weight' => 1500,
            'volume' => 12,
            'expected_departure_at' => now()->addDay(),
            'expected_arrival_at' => now()->addDays(10),
            'eta_at' => null,
            'status' => \App\Enums\ShipmentStatus::CREATED,
        ];
    }
}

