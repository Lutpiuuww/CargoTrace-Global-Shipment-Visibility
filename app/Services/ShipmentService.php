<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ShipmentService
{
    private const FIELDS = [
        'shipment_number', 'customer_id', 'carrier_id', 'origin_location_id',
        'destination_location_id', 'cargo_type', 'transport_mode', 'weight', 'volume',
        'expected_departure_at', 'expected_arrival_at', 'eta_at',
    ];

    private const ITEM_FIELDS = ['description', 'quantity', 'unit', 'declared_value', 'sku'];

    public function __construct(private readonly AuditLogService $auditLog, private readonly ShipmentEtaService $etaService, private readonly ShipmentNotificationService $notifications)
    {
    }

    public function create(array $input, User $actor): Shipment
    {
        Gate::forUser($actor)->authorize('create', Shipment::class);

        return $this->handleDuplicate(function () use ($input, $actor) {
            return DB::transaction(function () use ($input, $actor) {
                $data = $this->validate($input);
                $shipment = Shipment::query()->create(Arr::only($data, self::FIELDS) + ['status' => ShipmentStatus::CREATED]);
                $this->syncItems($shipment, $data['items'] ?? []);
                $origin = $shipment->origin;
                $shipment->trackingEvents()->create([
                    'created_by' => $actor->getKey(),
                    'event_type' => ShipmentStatus::CREATED->value,
                    'occurred_at' => now(),
                    'location_id' => $origin->getKey(),
                    'latitude' => $origin->latitude,
                    'longitude' => $origin->longitude,
                    'description' => 'Shipment created.',
                    'is_exception' => false,
                ]);
                $this->auditLog->record($shipment, 'shipment.created', $actor, after: $this->snapshot($shipment));
                $this->notifications->send($shipment, 'SHIPMENT_CREATED', 'Pengiriman dibuat',
                    $shipment->shipment_number.' tercatat dari '.$origin->name.' menuju '.$shipment->destination->name.'.');

                return $shipment;
            });
        });
    }

    public function update(Shipment $shipment, array $input, User $actor): Shipment
    {
        Gate::forUser($actor)->authorize('update', $shipment);

        return $this->handleDuplicate(function () use ($shipment, $input, $actor) {
            return DB::transaction(function () use ($shipment, $input, $actor) {
                $record = Shipment::query()->lockForUpdate()->findOrFail($shipment->getKey());
                $data = $this->validate($input, $record);
                if ($data === []) {
                    throw ValidationException::withMessages(['shipment' => 'Provide at least one editable field.']);
                }
                $before = $this->snapshot($record);
                $previousDelay = $this->etaService->assess($record);
                $record->fill(Arr::only($data, self::FIELDS))->save();
                if (array_key_exists('items', $data)) {
                    $this->syncItems($record, $data['items']);
                }
                $this->auditLog->record($record, 'shipment.updated', $actor, $before, $this->snapshot($record));
                $currentDelay = $this->etaService->assess($record);
                if (array_key_exists('eta_at', $data) && $currentDelay['is_delayed']
                    && (! $previousDelay['is_delayed'] || $previousDelay['severity'] !== $currentDelay['severity'])) {
                    $this->notifications->send($record, 'ETA_DELAYED', 'Estimasi tiba berubah',
                        $record->shipment_number.' diperkirakan terlambat dengan tingkat '.$currentDelay['severity'].'. Periksa ETA terbaru.');
                }

                return $record;
            });
        });
    }

    public function archive(Shipment $shipment, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $shipment);
        DB::transaction(function () use ($shipment, $actor) {
            $record = Shipment::query()->lockForUpdate()->findOrFail($shipment->getKey());
            $before = $this->snapshot($record);
            $record->delete();
            $this->auditLog->record($record, 'shipment.archived', $actor, $before, [
                'deleted_at' => $record->deleted_at->toISOString(),
            ]);
        });
    }

    private function validate(array $input, ?Shipment $shipment = null): array
    {
        $required = $shipment === null ? ['required'] : ['sometimes', 'required'];
        $uniqueNumber = Rule::unique('shipments', 'shipment_number');
        if ($shipment !== null) {
            $uniqueNumber->ignore($shipment->getKey());
        }
        $rules = [
            'shipment_number' => [...$required, 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $uniqueNumber],
            'customer_id' => [...$required, 'integer', Rule::exists('users', 'id')->where('role', UserRole::CUSTOMER->value)->where('is_active', true)],
            'carrier_id' => [...$required, 'integer', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_location_id' => [...$required, 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_location_id' => [...$required, 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'cargo_type' => [...$required, 'string', 'max:255'],
            'transport_mode' => ['sometimes', 'nullable', Rule::in(['AIR', 'SEA', 'LAND'])],
            'is_demo' => ['prohibited'],
            'demo_route_points' => ['prohibited'],
            'weight' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'volume' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'expected_departure_at' => [...$required, 'date'],
            'expected_arrival_at' => [...$required, 'date'],
            'eta_at' => ['sometimes', 'nullable', 'date'],
            'status' => ['prohibited'],
            'created_by' => ['prohibited'],
            'actor_id' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'items' => ['sometimes', 'array', 'list', 'max:100'],
            'items.*' => ['required', 'array:id,description,quantity,unit,declared_value,sku'],
            'items.*.id' => $shipment === null
                ? ['prohibited']
                : ['sometimes', 'required', 'integer', 'distinct', Rule::exists('shipment_items', 'id')->where('shipment_id', $shipment->getKey())],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'items.*.unit' => ['sometimes', 'nullable', 'string', 'max:255'],
            'items.*.declared_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'items.*.sku' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
        $data = Validator::make($input, $rules)->validate();
        $effective = array_replace($shipment?->only(self::FIELDS) ?? [], $data);
        Validator::make($effective, [
            'destination_location_id' => ['different:origin_location_id'],
            'expected_arrival_at' => ['after:expected_departure_at'],
            'eta_at' => ['nullable', 'after_or_equal:expected_departure_at'],
        ])->validate();

        foreach (['expected_departure_at', 'expected_arrival_at', 'eta_at'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = CarbonImmutable::parse($data[$field])->utc();
            }
        }

        return $data;
    }

    private function syncItems(Shipment $shipment, array $items): void
    {
        $retained = [];
        foreach ($items as $item) {
            $attributes = Arr::only($item, self::ITEM_FIELDS);
            if (isset($item['id'])) {
                $record = $shipment->items()->findOrFail($item['id']);
                $record->fill($attributes)->save();
            } else {
                $record = $shipment->items()->create($attributes);
            }
            $retained[] = $record->getKey();
        }
        $shipment->items()->whereNotIn('id', $retained)->delete();
    }

    private function snapshot(Shipment $shipment): array
    {
        return $shipment->only([...self::FIELDS, 'status']) + [
            'items' => $shipment->items()->orderBy('id')->get(['id', ...self::ITEM_FIELDS])->toArray(),
        ];
    }

    private function handleDuplicate(callable $callback): Shipment
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException('The shipment number is already in use.', $exception);
        }
    }
}
