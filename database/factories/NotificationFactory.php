<?php

namespace Database\Factories;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notification> */
class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'shipment_id' => null,
            'type' => 'STATUS_UPDATED',
            'title' => 'Shipment update',
            'message' => 'A shipment status has changed.',
            'read_at' => null,
        ];
    }
}

