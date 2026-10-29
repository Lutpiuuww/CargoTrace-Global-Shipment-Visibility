<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(static fn () => throw new \LogicException('Tracking events are immutable.'));
        static::deleting(static fn () => throw new \LogicException('Tracking events are immutable.'));
    }

    protected $fillable = ['shipment_id', 'created_by', 'event_type', 'occurred_at', 'location_id', 'latitude', 'longitude', 'description', 'is_exception'];
    protected function casts(): array { return ['occurred_at' => 'datetime', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'is_exception' => 'boolean']; }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
}
