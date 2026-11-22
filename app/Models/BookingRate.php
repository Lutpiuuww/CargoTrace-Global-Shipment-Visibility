<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'base_idr' => 'integer', 'per_kg_idr' => 'integer',
            'packing_idr' => 'integer', 'volumetric_divisor' => 'integer'];
    }

    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_location_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_location_id'); }
}
