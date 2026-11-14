<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\Concerns\AuthorizesOperationalUser;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentExceptionService
{
    use AuthorizesOperationalUser;

    private const TRANSITIONS = [
        'OPEN' => ['INVESTIGATING'],
        'INVESTIGATING' => ['RESOLVED'],
        'RESOLVED' => [],
    ];

    public function __construct(private readonly AuditLogService $auditLog, private readonly ShipmentNotificationService $notifications)
    {
    }

    public function create(
        Shipment $shipment,
        User $actor,
        ExceptionType $type,
        string $severity,
        string $description,
        ?CarbonInterface $detectedAt = null,
    ): ShipmentException {
        $this->authorizeOperationalUser($actor);

        return DB::transaction(function () use ($shipment, $actor, $type, $severity, $description, $detectedAt) {
            if ($detectedAt !== null && ($detectedAt->greaterThan(now()) || $detectedAt->lessThan($shipment->created_at))) {
                throw ValidationException::withMessages(['detected_at' => 'Exception time must fall between shipment creation and now.']);
            }
            $exception = $shipment->exceptions()->create([
                'created_by' => $actor->getKey(),
                'type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'description' => $description,
                'detected_at' => $detectedAt ?? now(),
            ]);

            $this->auditLog->record($exception, 'shipment_exception.created', $actor, after: [
                'shipment_id' => $shipment->getKey(),
                'type' => $type->value,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN->value,
                'detected_at' => $exception->detected_at->toISOString(),
            ]);
            $this->notifications->send($shipment, 'EXCEPTION_UPDATED', 'Kendala pengiriman dilaporkan',
                $shipment->shipment_number.' memiliki kendala '.strtolower(str_replace('_', ' ', $type->value)).'. Silakan periksa detail dan tindak lanjutnya.');

            return $exception;
        });
    }

    public function transition(ShipmentException $exception, ExceptionStatus $nextStatus, User $actor): ShipmentException
    {
        return $this->update($exception, $actor, ['status' => $nextStatus]);
    }

    /** @param array{status?: ExceptionStatus, severity?: string, description?: string} $attributes */
    public function update(ShipmentException $exception, User $actor, array $attributes): ShipmentException
    {
        $this->authorizeOperationalUser($actor);

        return DB::transaction(function () use ($exception, $actor, $attributes) {
            $lockedException = ShipmentException::query()->lockForUpdate()->findOrFail($exception->getKey());
            $currentStatus = $lockedException->status;
            $nextStatus = $attributes['status'] ?? $currentStatus;

            if ($nextStatus !== $currentStatus && ! in_array($nextStatus->value, self::TRANSITIONS[$currentStatus->value] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "The exception cannot transition from {$currentStatus->value} to {$nextStatus->value}.",
                ]);
            }

            $before = [
                'status' => $currentStatus->value,
                'severity' => $lockedException->severity,
                'description' => $lockedException->description,
            ];
            $lockedException->status = $nextStatus;

            foreach (['severity', 'description'] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $lockedException->{$field} = $attributes[$field];
                }
            }

            if ($nextStatus === ExceptionStatus::RESOLVED && $currentStatus !== ExceptionStatus::RESOLVED) {
                $lockedException->resolved_by = $actor->getKey();
                $lockedException->resolved_at = now();
            }

            $lockedException->save();
            $action = $nextStatus !== $currentStatus
                ? 'shipment_exception.status_transitioned'
                : 'shipment_exception.updated';
            $this->auditLog->record($lockedException, $action, $actor, $before, [
                'status' => $nextStatus->value,
                'severity' => $lockedException->severity,
                'description' => $lockedException->description,
                'resolved_by' => $lockedException->resolved_by,
                'resolved_at' => $lockedException->resolved_at?->toISOString(),
            ]);
            if ($nextStatus !== $currentStatus) {
                $this->notifications->send($lockedException->shipment, 'EXCEPTION_UPDATED', 'Status kendala diperbarui',
                    'Kendala pada '.$lockedException->shipment->shipment_number.' kini berstatus '.strtolower($nextStatus->value).'.');
            }

            return $lockedException;
        });
    }
}
