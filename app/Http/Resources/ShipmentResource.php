<?php

namespace App\Http\Resources;

use App\Services\ShipmentEtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'customer_id' => $this->customer_id,
            'carrier_id' => $this->carrier_id,
            'origin_location_id' => $this->origin_location_id,
            'destination_location_id' => $this->destination_location_id,
            'status' => $this->status->value,
            'cargo_type' => $this->cargo_type,
            'transport_mode' => $this->transport_mode,
            'is_demo' => $this->is_demo,
            'weight' => $this->weight,
            'volume' => $this->volume,
            'expected_departure_at' => $this->expected_departure_at?->toISOString(),
            'expected_arrival_at' => $this->expected_arrival_at?->toISOString(),
            'eta_at' => $this->eta_at?->toISOString(),
            'delay' => app(ShipmentEtaService::class)->assess($this->resource),
            'carrier' => $this->whenLoaded('carrier', fn () => [
                'id' => $this->carrier->id,
                'name' => $this->carrier->name,
                'code' => $this->carrier->code,
            ]),
            'origin' => $this->whenLoaded('origin', fn () => [
                'id' => $this->origin->id,
                'name' => $this->origin->name,
                'city' => $this->origin->city,
                'country' => $this->origin->country,
                'country_code' => $this->origin->country_code,
            ]),
            'destination' => $this->whenLoaded('destination', fn () => [
                'id' => $this->destination->id,
                'name' => $this->destination->name,
                'city' => $this->destination->city,
                'country' => $this->destination->country,
                'country_code' => $this->destination->country_code,
            ]),
            'items' => ShipmentItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
