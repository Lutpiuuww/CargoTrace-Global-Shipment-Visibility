<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function save(Carrier|Location $record, array $attributes, User $actor): Carrier|Location
    {
        Gate::forUser($actor)->authorize($record->exists ? 'update' : 'create', $record->exists ? $record : $record::class);

        try {
            return DB::transaction(function () use ($record, $attributes, $actor) {
                $creating = ! $record->exists;
                if (! $creating) {
                    $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
                }

                $before = $creating ? null : $record->only($record->getFillable());
                $record->fill($attributes);
                if ($creating && ! array_key_exists('is_active', $attributes)) {
                    $record->is_active = true;
                }
                $record->save();
                $after = $record->only($record->getFillable());
                $action = $creating ? 'created' : 'updated';
                if (! $creating && $before['is_active'] !== $after['is_active']) {
                    $action = $after['is_active'] ? 'reactivated' : 'deactivated';
                }

                $this->auditLog->record($record, ($record instanceof Carrier ? 'carrier.' : 'location.').$action, $actor, $before, $after);

                return $record;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                $record instanceof Carrier ? 'code' : 'name' => 'This carrier code or location and country combination is already registered.',
            ]);
        }
    }

    public function deactivate(Carrier|Location $record, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $record);
        $this->save($record, ['is_active' => false], $actor);
    }
}
