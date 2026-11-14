<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\Concerns\AuthorizesOperationalUser;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingEventService
{
    use AuthorizesOperationalUser;

    public function __construct(private readonly AuditLogService $auditLog, private readonly ShipmentNotificationService $notifications)
    {
    }

    public function record(
        Shipment $shipment,
        User $actor,
        string $eventType,
        ?CarbonInterface $occurredAt = null,
        ?Location $location = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $description = null,
        bool $isException = false,
    ): TrackingEvent {
        $this->authorizeOperationalUser($actor);

        return DB::transaction(function () use ($shipment, $actor, $eventType, $occurredAt, $location, $latitude, $longitude, $description, $isException) {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $timestamp = $occurredAt ?? now();
            if ($timestamp->greaterThan(now())) {
                throw ValidationException::withMessages(['occurred_at' => 'A tracking event cannot be in the future.']);
            }
            if ($timestamp->lessThan($lockedShipment->created_at)) {
                throw ValidationException::withMessages(['occurred_at' => 'A tracking event cannot predate the shipment.']);
            }
            if ($location !== null && ! $location->is_active) {
                throw ValidationException::withMessages(['location_id' => 'The location is inactive.']);
            }
            if (($latitude === null) !== ($longitude === null) || ($latitude !== null && ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180))) {
                throw ValidationException::withMessages(['coordinates' => 'Provide a valid latitude and longitude pair.']);
            }
            $latestEvent = $lockedShipment->trackingEvents()->latest('occurred_at')->latest('id')->first();

            if ($latestEvent !== null && $timestamp->lessThan($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'A tracking event cannot be earlier than the latest event on this shipment.',
                ]);
            }

            $event = $lockedShipment->trackingEvents()->create([
                'created_by' => $actor->getKey(),
                'event_type' => $eventType,
                'occurred_at' => $timestamp,
                'location_id' => $location?->getKey(),
                'latitude' => $latitude ?? $location?->latitude,
                'longitude' => $longitude ?? $location?->longitude,
                'description' => $description,
                'is_exception' => $isException,
            ]);

            $this->auditLog->record($event, 'tracking_event.created', $actor, after: [
                'shipment_id' => $shipment->getKey(),
                'event_type' => $event->event_type,
                'occurred_at' => $event->occurred_at->toISOString(),
                'location_id' => $event->location_id,
                'is_exception' => $event->is_exception,
            ]);

            $type = strtoupper(str_replace([' ', '-'], '_', trim($eventType)));
            $message = in_array($type, ['RETURNING', 'RETURN_TO_ORIGIN', 'VEHICLE_RETURNING'], true)
                ? $lockedShipment->shipment_number.' tercatat sedang kembali dari '.$lockedShipment->destination->name.' menuju '.$lockedShipment->origin->name
                    .($location ? '. Lokasi kendaraan: '.$location->name.'.' : '.')
                : $lockedShipment->shipment_number.' mendapat pembaruan perjalanan: '.strtolower(str_replace('_', ' ', $eventType))
                    .($location ? ' di '.$location->name : '')
                    .($description ? '. '.$description : '.');
            $this->notifications->send($lockedShipment, 'TRACKING_UPDATED', 'Pembaruan posisi pengiriman', $message);

            return $event;
        });
    }
}
