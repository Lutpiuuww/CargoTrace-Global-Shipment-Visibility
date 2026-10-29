<?php

namespace App\Models;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    use HasFactory;

    protected $table = 'shipment_exceptions';
    protected $fillable = ['shipment_id', 'created_by', 'resolved_by', 'type', 'severity', 'status', 'description', 'detected_at', 'resolved_at'];
    protected function casts(): array { return ['type' => ExceptionType::class, 'status' => ExceptionStatus::class, 'detected_at' => 'datetime', 'resolved_at' => 'datetime']; }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function resolver(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }
}
