<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'actor_id' => \App\Models\User::factory()->state(['role' => \App\Enums\UserRole::LOGISTICS_OPERATOR]),
            'action' => 'shipment.created',
            'auditable_type' => \App\Models\Shipment::class,
            'auditable_id' => \App\Models\Shipment::factory(),
            'before_data' => null,
            'after_data' => ['status' => 'CREATED'],
            'created_at' => now(),
        ];
    }
}

