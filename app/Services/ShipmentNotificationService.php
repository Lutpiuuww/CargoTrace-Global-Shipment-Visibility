<?php

namespace App\Services;

use App\Models\Shipment;

class ShipmentNotificationService
{
    public function send(Shipment $shipment, string $type, string $title, string $message): void
    {
        $shipment->notifications()->create([
            'user_id' => $shipment->customer_id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }
}
