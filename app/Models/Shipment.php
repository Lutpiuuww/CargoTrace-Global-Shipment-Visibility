<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Services\TransportRoutes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    public function mapRoute(bool $fetchRoad = false): array
    {
        if ($this->carrier_route_points) {
            return $this->carrier_route_points;
        }
        if ($this->is_demo && count($this->demo_route_points ?? []) >= 2) {
            return $this->demo_route_points;
        }
        $from = $this->origin;
        $to = $this->destination;
        if (!in_array($this->transport_mode, ['AIR','LAND','SEA'], true)
            || $from?->latitude === null || $from->longitude === null
            || $to?->latitude === null || $to->longitude === null) {
            return [];
        }
        if ($this->transport_mode === 'AIR') {
            return TransportRoutes::air($from, $to);
        }
        if ($this->transport_mode === 'LAND') {
            $road = TransportRoutes::road($from, $to, $fetchRoad);
            if ($road) return $road;
        }
        // Intermediate points trace approximate corridors for the published booking tariffs.
        $corridors = match ($this->transport_mode) {
            'LAND' => ['Jakarta|Surabaya' => [[-6.35,107.36],[-6.46,107.67],[-6.68,108.5],[-6.91,109.13],[-6.97,110.42],[-7.48,110.74],[-7.47,111.53],[-7.52,112.23]]],
            'SEA' => [
                'Lhokseumawe|Batam' => [
                    [5.26,97.032], [5.32,97.05], [5.39,97.42], [5.27,97.95], [4.82,98.57],
                    [4.07,99.42], [3.36,100.24], [2.91,100.94], [2.62,101.29],
                    [2.40,101.72], [2.14,102.13], [1.87,102.58], [1.53,103.02],
                    [1.26,103.34], [1.18,103.56], [1.195,103.745], [1.19,103.75],
                    [1.19,103.77], [1.23,103.93], [1.21,104.04], [1.195,104.04],
                ],
                'Lagos|Hamburg' => [[5,3], [4,-4],[4,-12],[16,-18],[36,-11],[48,-6],[51,1.5],[54,5],[54,8.3],[53.9,9]],
                'Rotterdam|Singapore' => [[52,3.8],[51,1.5],[48,-6],[43,-10],[36.8,-10],[35.96,-5.6],[37,0],[37.5,10],[35.8,15],[31.3,32.35],[30,32.58],[27.7,34],[13,43],[12.4,44],[14,55],[6,79],[5.5,81],[6,94],[6.1,97],[4,99.6],[2,102],[1.2,103.5]],
                'Santos|Vancouver' => [[-25,-44],[-34,-50],[-48,-63],[-55,-64],[-57,-69],[-54,-76],[-42,-78],[-20,-76],[-3,-84],[16,-106],[32,-123],[47,-127],[48.4,-124.7],[48.3,-123.2],[49,-123.4]],
            ],
            default => [],
        };
        $waypoints = $corridors[$from->city.'|'.$to->city] ?? array_reverse($corridors[$to->city.'|'.$from->city] ?? []);
        if ($waypoints === []) {
            return $this->transport_mode === 'SEA' ? TransportRoutes::sea($from, $to) : [];
        }
        // These port records use onshore reference pins. The corridor ends in their approaches.
        if ($this->transport_mode === 'SEA' && in_array($from->city.'|'.$to->city, ['Lhokseumawe|Batam', 'Batam|Lhokseumawe'], true)) {
            return $waypoints;
        }
        return [[(float) $from->latitude, (float) $from->longitude], ...$waypoints, [(float) $to->latitude, (float) $to->longitude]];
    }

    protected $fillable = ['shipment_number', 'customer_id', 'carrier_id', 'origin_location_id', 'destination_location_id', 'cargo_type', 'transport_mode', 'weight', 'volume', 'expected_departure_at', 'expected_arrival_at', 'eta_at', 'status', 'is_demo', 'demo_route_points', 'vehicle_name', 'vehicle_identifier', 'weather_condition', 'weather_temp_c', 'weather_impact', 'speed_kmh'];
    protected function casts(): array { return ['carrier_route_points' => 'array', 'status' => ShipmentStatus::class, 'is_demo' => 'boolean', 'demo_route_points' => 'array', 'weight' => 'decimal:2', 'volume' => 'decimal:2', 'expected_departure_at' => 'datetime', 'expected_arrival_at' => 'datetime', 'eta_at' => 'datetime', 'weather_temp_c' => 'decimal:1', 'speed_kmh' => 'integer']; }
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function carrier(): BelongsTo { return $this->belongsTo(Carrier::class); }
    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_location_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_location_id'); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class); }
    public function exceptions(): HasMany { return $this->hasMany(ShipmentException::class); }
    public function notifications(): HasMany { return $this->hasMany(Notification::class); }
}
