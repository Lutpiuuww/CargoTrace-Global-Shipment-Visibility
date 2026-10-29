<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function record(
        Model $auditable,
        string $action,
        ?User $actor,
        ?array $before = null,
        ?array $after = null,
        ?string $ipAddress = null,
    ): AuditLog {
        if ($ipAddress === null && ! app()->runningInConsole()) {
            $ipAddress = request()->ip();
        }

        return AuditLog::query()->create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'before_data' => $before,
            'after_data' => $after,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
