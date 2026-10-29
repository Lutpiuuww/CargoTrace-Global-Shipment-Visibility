<?php

namespace Database\Factories;

use App\Models\TrackingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrackingEvent> */
class TrackingEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => \App\Models\Shipment::factory(),
            'created_by' => \App\Models\User::factory()->state(['role' => \App\Enums\UserRole::LOGISTICS_OPERATOR]),
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now(),
            'location_id' => \App\Models\Location::factory(),
            'description' => 'Cargo checkpoint recorded.',
            'is_exception' => false,
        ];
    }
}

