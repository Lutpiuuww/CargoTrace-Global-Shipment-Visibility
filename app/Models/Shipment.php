<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['shipment_number', 'customer_id', 'carrier_id', 'origin_location_id', 'destination_location_id', 'cargo_type', 'transport_mode', 'weight', 'volume', 'expected_departure_at', 'expected_arrival_at', 'eta_at', 'status', 'is_demo', 'demo_route_points', 'vehicle_name', 'vehicle_identifier', 'weather_condition', 'weather_temp_c', 'weather_impact', 'speed_kmh'];
    protected function casts(): array { return ['status' => ShipmentStatus::class, 'is_demo' => 'boolean', 'demo_route_points' => 'array', 'weight' => 'decimal:2', 'volume' => 'decimal:2', 'expected_departure_at' => 'datetime', 'expected_arrival_at' => 'datetime', 'eta_at' => 'datetime', 'weather_temp_c' => 'decimal:1', 'speed_kmh' => 'integer']; }
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function carrier(): BelongsTo { return $this->belongsTo(Carrier::class); }
    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_location_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_location_id'); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class); }
    public function exceptions(): HasMany { return $this->hasMany(ShipmentException::class); }
    public function notifications(): HasMany { return $this->hasMany(Notification::class); }
}
