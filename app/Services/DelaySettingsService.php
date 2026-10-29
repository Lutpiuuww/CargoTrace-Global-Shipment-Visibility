<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DelaySettingsService
{
    public function thresholds(): array
    {
        $row = DB::table('delay_settings')->where('id', 1)->first();

        return [
            'low_max_hours' => (float) ($row?->low_max_hours ?? config('cargotrace.delay_severity.low_max_hours', 6)),
            'medium_max_hours' => (float) ($row?->medium_max_hours ?? config('cargotrace.delay_severity.medium_max_hours', 24)),
        ];
    }

    public function update(User $actor, float $low, float $medium): array
    {
        abort_unless($actor->is_active && $actor->role === UserRole::ADMINISTRATOR, 403);
        if ($low <= 0 || $medium <= $low) {
            throw ValidationException::withMessages(['medium_max_hours' => 'The medium threshold must exceed the positive low threshold.']);
        }

        return DB::transaction(function () use ($actor, $low, $medium) {
            $before = $this->thresholds();
            DB::table('delay_settings')->updateOrInsert(['id' => 1], [
                'low_max_hours' => $low, 'medium_max_hours' => $medium,
                'updated_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $after = $this->thresholds();
            DB::table('audit_logs')->insert([
                'actor_id' => $actor->id, 'action' => 'delay_settings.updated',
                'auditable_type' => self::class, 'auditable_id' => 1,
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $after;
        });
    }
}
