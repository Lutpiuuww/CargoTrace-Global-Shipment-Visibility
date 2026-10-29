<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'city', 'country', 'country_code', 'latitude', 'longitude', 'timezone', 'is_active'];
    protected function casts(): array { return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'is_active' => 'boolean']; }
    public function originShipments(): HasMany { return $this->hasMany(Shipment::class, 'origin_location_id'); }
    public function destinationShipments(): HasMany { return $this->hasMany(Shipment::class, 'destination_location_id'); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class); }
}
