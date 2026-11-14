<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\Concerns\AuthorizesOperationalUser;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentStatusService
{
    use AuthorizesOperationalUser;

    private const TRANSITIONS = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ];

    public function __construct(private readonly AuditLogService $auditLog, private readonly ShipmentNotificationService $notifications)
    {
    }

    public function transition(
        Shipment $shipment,
        ShipmentStatus $nextStatus,
        User $actor,
        ?CarbonInterface $occurredAt = null,
        ?Location $location = null,
        ?string $description = null,
    ): Shipment {
        $this->authorizeOperationalUser($actor);

        return DB::transaction(function () use ($shipment, $nextStatus, $actor, $occurredAt, $location, $description) {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->getKey());
            $currentStatus = $lockedShipment->status;

            if (! in_array($nextStatus->value, self::TRANSITIONS[$currentStatus->value] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "The shipment cannot transition from {$currentStatus->value} to {$nextStatus->value}.",
                ]);
            }

            $timestamp = $occurredAt ?? now();
            if ($timestamp->greaterThan(now())) {
                throw ValidationException::withMessages(['occurred_at' => 'A status transition cannot be in the future.']);
            }
            $latestEvent = $lockedShipment->trackingEvents()->latest('occurred_at')->first();

            if ($latestEvent !== null && $timestamp->lessThan($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'A status transition cannot be earlier than the latest tracking event.',
                ]);
            }

            $before = ['status' => $currentStatus->value];
            $lockedShipment->status = $nextStatus;
            $lockedShipment->save();

            $event = $lockedShipment->trackingEvents()->create([
                'created_by' => $actor->getKey(),
                'event_type' => $nextStatus->value,
                'occurred_at' => $timestamp,
                'location_id' => $location?->getKey(),
                'description' => $description,
                'is_exception' => false,
            ]);

            $this->auditLog->record($lockedShipment, 'shipment.status_transitioned', $actor, $before, [
                'status' => $nextStatus->value,
                'tracking_event_id' => $event->getKey(),
                'occurred_at' => $event->occurred_at->toISOString(),
            ]);
            $message = match ($nextStatus) {
                ShipmentStatus::BOOKED => $lockedShipment->shipment_number.' sudah dijadwalkan untuk dikirim ke '.$lockedShipment->destination->name.'.',
                ShipmentStatus::PICKED_UP => $lockedShipment->shipment_number.' sudah dijemput dan mulai menuju '.$lockedShipment->destination->name.'.',
                ShipmentStatus::IN_TRANSIT => $lockedShipment->shipment_number.' sedang dalam perjalanan menuju '.$lockedShipment->destination->name
                    .($location ? '. Pembaruan lokasi: '.$location->name.'.' : '. Lokasi terbaru belum dicatat.'),
                ShipmentStatus::DELIVERED => $lockedShipment->shipment_number.' telah tiba di tujuan '.$lockedShipment->destination->name.'.',
                default => $lockedShipment->shipment_number.' mendapat pembaruan status '.$nextStatus->value.'.',
            };
            $this->notifications->send($lockedShipment, 'STATUS_UPDATED', 'Pembaruan pengiriman', $message);

            return $lockedShipment;
        });
    }
}
