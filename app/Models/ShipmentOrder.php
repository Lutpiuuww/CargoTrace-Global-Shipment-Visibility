<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShipmentOrder extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['details' => 'array', 'quote' => 'array', 'total_idr' => 'integer',
            'payment_due_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function rate(): BelongsTo { return $this->belongsTo(BookingRate::class, 'booking_rate_id'); }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class)->withTrashed(); }
    public function payments(): HasMany { return $this->hasMany(SimulatedPayment::class); }

    public function latestPayment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SimulatedPayment::class)->latestOfMany();
    }

    public function paymentLabel(): string
    {
        return $this->payment_status !== 'PAID' && $this->payment_due_at->isPast()
            ? 'EXPIRED' : $this->payment_status;
    }
}
