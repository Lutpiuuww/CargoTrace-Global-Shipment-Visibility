<?php

namespace Database\Factories;

use App\Models\ShipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShipmentItem> */
class ShipmentItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => \App\Models\Shipment::factory(),
            'description' => 'Electronic component carton',
            'quantity' => 10,
            'unit' => 'carton',
            'declared_value' => 1250,
            'sku' => fake()->bothify('SKU-####'),
        ];
    }
}

