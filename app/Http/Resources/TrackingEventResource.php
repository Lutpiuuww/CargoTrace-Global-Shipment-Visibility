<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_type' => $this->event_type,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'location' => $this->whenLoaded('location', fn () => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'city' => $this->location->city,
                'country' => $this->location->country,
            ] : null),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'description' => $this->description,
            'is_exception' => $this->is_exception,
        ];
    }
}
