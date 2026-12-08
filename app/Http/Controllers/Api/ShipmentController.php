<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentExceptionResource;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\ShipmentExceptionService;
use App\Services\ShipmentService;
use App\Services\ShipmentStatusService;
use App\Services\TrackingEventService;
use App\Services\Integration\WeatherService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentStatusService $statusService,
        private readonly TrackingEventService $trackingEventService,
        private readonly ShipmentExceptionService $exceptionService,
        private readonly ShipmentService $shipmentService,
        private readonly WeatherService $weatherService,
    ) {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $request->validate([
            'shipment_number' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(ShipmentStatus::class)],
            'status_group' => ['sometimes', Rule::in(['NOT_STARTED'])],
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'is_delayed' => ['sometimes', 'boolean'],
            'from_date' => ['sometimes', 'date'],
            'to_date' => ['sometimes', 'date', ...($request->filled('from_date') ? ['after_or_equal:from_date'] : [])],
            'sort' => ['sometimes', Rule::in(['shipment_number', 'status', 'expected_departure_at', 'expected_arrival_at', 'created_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = $this->visibleShipments($request)->with(['carrier', 'origin', 'destination']);

        if (isset($filters['shipment_number'])) {
            $search = '%'.$filters['shipment_number'].'%';
            $query->where(function (Builder $numbers) use ($search) {
                $numbers->where('shipment_number', 'like', $search)
                    ->orWhereRaw("REPLACE(shipment_number, 'CT-DEMO-', 'CT-') LIKE ?", [$search]);
            });
        }
        if (($filters['status_group'] ?? null) === 'NOT_STARTED') {
            $query->whereIn('status', [ShipmentStatus::CREATED->value, ShipmentStatus::BOOKED->value, ShipmentStatus::PICKED_UP->value]);
        }
        foreach (['status', 'carrier_id', 'origin_location_id', 'destination_location_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['from_date'])) {
            $query->whereDate('expected_departure_at', '>=', $filters['from_date']);
        }
        if (isset($filters['to_date'])) {
            $query->whereDate('expected_arrival_at', '<=', $filters['to_date']);
        }
        if (array_key_exists('is_delayed', $filters)) {
            if ($request->boolean('is_delayed')) {
                $query->whereNotNull('eta_at')->whereColumn('eta_at', '>', 'expected_arrival_at');
            } else {
                $query->where(fn (Builder $builder) => $builder
                    ->whereNull('eta_at')
                    ->orWhereColumn('eta_at', '<=', 'expected_arrival_at'));
            }
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        return ShipmentResource::collection($query
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction)
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString());
    }

    public function show(Request $request, int $shipment)
    {
        $record = $this->findVisibleShipment($request, $shipment)->load([
            'carrier', 'origin', 'destination', 'items',
        ]);
        Gate::authorize('view', $record);

        return new ShipmentResource($record);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);
        $record = $this->shipmentService->create($request->all(), $request->user());

        return (new ShipmentResource($record->load(['carrier', 'origin', 'destination', 'items'])))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, int $shipment): ShipmentResource
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('update', $record);
        $updated = $this->shipmentService->update($record, $request->all(), $request->user());

        return new ShipmentResource($updated->load(['carrier', 'origin', 'destination', 'items']));
    }

    public function destroy(Request $request, int $shipment): Response
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('delete', $record);
        $this->shipmentService->archive($record, $request->user());

        return response()->noContent();
    }

    public function tracking(Request $request, int $shipment)
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('view', $record);

        $pagination = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $perPage = $pagination['per_page'] ?? 20;

        return TrackingEventResource::collection($record->trackingEvents()
            ->with('location')
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString());
    }

    public function saveCarrierRoute(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('update', $record);
        $data = $request->validate([
            'type' => ['required', 'in:LineString'],
            'coordinates' => ['required', 'array', 'list', 'min:2', 'max:5000'],
            'coordinates.*' => ['required', 'array', 'list', 'size:2'],
            'coordinates.*.0' => ['required', 'numeric', 'between:-180,180'],
            'coordinates.*.1' => ['required', 'numeric', 'between:-90,90'],
        ]);
        $record->carrier_route_points = array_map(
            fn (array $point) => [(float) $point[1], (float) $point[0]],
            $data['coordinates']
        );
        $record->save();

        return response()->json(['saved' => true]);
    }

    public function map(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('view', $record);
        $record->load(['origin', 'destination']);
        $points = $record->trackingEvents()->with('location')->orderBy('occurred_at')->orderBy('id')->get()
            ->filter(fn ($event) => ($event->latitude ?? $event->location?->latitude) !== null
                && ($event->longitude ?? $event->location?->longitude) !== null)
            ->map(fn ($event) => [
                'event_id' => $event->id, 'event_type' => $event->event_type,
                'occurred_at' => $event->occurred_at->toISOString(),
                'location_name' => $event->location?->name,
                'latitude' => (float) ($event->latitude ?? $event->location->latitude),
                'longitude' => (float) ($event->longitude ?? $event->location->longitude),
            ])->values();
        return response()->json(['data' => [
            'shipment_id' => $record->id,
            'transport_mode' => $record->transport_mode,
            'is_demo' => (bool) $record->is_demo,
            'carrier_route_provided' => (bool) $record->carrier_route_points,
            'planned_route_points' => $record->mapRoute(fetchRoad: true),
            'origin' => ['name' => $record->origin->name, 'city' => $record->origin->city, 'latitude' => (float) $record->origin->latitude, 'longitude' => (float) $record->origin->longitude],
            'destination' => ['name' => $record->destination->name, 'city' => $record->destination->city, 'latitude' => (float) $record->destination->latitude, 'longitude' => (float) $record->destination->longitude],
            'points' => $points,
            'latest_position' => $points->last(),
        ]]);
    }

    public function weather(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('view', $record);
        $latest = $record->trackingEvents()->with('location')->orderByDesc('occurred_at')->orderByDesc('id')
            ->get()->first(fn ($event) => ($event->latitude ?? $event->location?->latitude) !== null
                && ($event->longitude ?? $event->location?->longitude) !== null);
        $location = $latest?->location ?? $record->origin;
        $latitude = (float) ($latest->latitude ?? $location->latitude);
        $longitude = (float) ($latest->longitude ?? $location->longitude);
        $weather = $this->weatherService->current($latitude, $longitude);
        if ($weather === null) {
            return response()->json([
                'message' => 'Weather data is temporarily unavailable.', 'code' => 'EXTERNAL_API_UNAVAILABLE',
            ], 503);
        }
        return response()->json(['data' => [
            'shipment_id' => $record->id,
            'position' => ['latitude' => $latitude, 'longitude' => $longitude],
            'weather' => $weather,
        ]]);
    }

    public function routeConditions(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('view', $record);
        $record->load(['origin', 'destination']);
        $latest = $record->trackingEvents()->with('location')->orderByDesc('occurred_at')->orderByDesc('id')
            ->get()->first(fn ($event) => ($event->latitude ?? $event->location?->latitude) !== null
                && ($event->longitude ?? $event->location?->longitude) !== null);
        $position = $latest?->location ?? $record->origin;
        $latitude = (float) ($latest->latitude ?? $position->latitude);
        $longitude = (float) ($latest->longitude ?? $position->longitude);
        $current = $this->weatherService->current($latitude, $longitude);
        if ($current === null) return response()->json([
            'message' => 'Route weather data is temporarily unavailable.', 'code' => 'EXTERNAL_API_UNAVAILABLE',
        ], 503);

        $destinationWeather = $this->weatherService->current((float) $record->destination->latitude,
            (float) $record->destination->longitude);
        $classify = static function (array $weather): string {
            $gust = $weather['wind_gust_kmh'] ?? $weather['wind_speed_kmh'];
            return in_array($weather['weather_code'], [95, 96, 99], true) || $gust >= 75 || $weather['precipitation_mm'] >= 20
                ? 'HIGH' : ($gust >= 45 || $weather['precipitation_mm'] >= 8 ? 'ELEVATED' : 'LOW');
        };
        $levels = ['LOW' => 0, 'ELEVATED' => 1, 'HIGH' => 2];
        $risk = $classify($current);
        $destinationRisk = $destinationWeather ? $classify($destinationWeather) : null;
        if ($destinationRisk && $levels[$destinationRisk] > $levels[$risk]) $risk = $destinationRisk;
        $marine = null;
        if ($record->transport_mode === 'SEA') {
            $route = $record->mapRoute();
            $midpoint = $route[(int) floor(count($route) / 2)] ?? null;
            if (is_array($midpoint) && isset($midpoint[0], $midpoint[1])) {
                $marine = $this->weatherService->marine((float) $midpoint[0], (float) $midpoint[1]);
                if (($marine['wave_height_m'] ?? 0) >= 4) $risk = 'HIGH';
                elseif (($marine['wave_height_m'] ?? 0) >= 2.5 && $risk === 'LOW') $risk = 'ELEVATED';
            }
        }

        return response()->json(['data' => [
            'shipment_id' => $record->id,
            'risk' => $risk,
            'weather' => $current,
            'destination_weather' => $destinationWeather,
            'destination_risk' => $destinationRisk,
            'marine' => $marine,
            'position' => ['latitude' => $latitude, 'longitude' => $longitude,
                'recorded_at' => $latest?->occurred_at?->toISOString(), 'source' => $latest ? 'tracking_event' : 'origin'],
            'disclaimer' => 'Weather model conditions near a recorded point; not live vehicle GPS, a storm alert, or an operational delay.',
        ]]);
    }

    public function storeTrackingEvent(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('update', $record);

        $data = $request->validate([
            'event_type' => ['required', 'string', 'max:80'],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_exception' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('latitude', $data) !== array_key_exists('longitude', $data)) {
            throw ValidationException::withMessages(['coordinates' => 'Latitude and longitude must be provided together.']);
        }
        if (empty($data['location_id']) && ! isset($data['latitude'], $data['longitude'])) {
            throw ValidationException::withMessages(['location_id' => 'Provide a location or a complete coordinate pair.']);
        }

        $location = isset($data['location_id']) ? Location::query()->findOrFail($data['location_id']) : null;
        $event = $this->trackingEventService->record(
            $record,
            $request->user(),
            $data['event_type'],
            Carbon::parse($data['occurred_at']),
            $location,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
            $data['description'] ?? null,
            $data['is_exception'] ?? false,
        );

        return response()->json(['data' => (new TrackingEventResource($event->load('location')))->resolve($request)], 201);
    }

    public function transitionStatus(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('update', $record);
        $data = $request->validate([
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'occurred_at' => ['sometimes', 'nullable', 'date'],
            'location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        try {
            $updated = $this->statusService->transition(
                $record,
                ShipmentStatus::from($data['status']),
                $request->user(),
                isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : null,
                isset($data['location_id']) ? Location::query()->findOrFail($data['location_id']) : null,
                $data['note'] ?? null,
            );
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'The shipment status transition is invalid.',
                'errors' => $exception->errors(),
                'code' => array_key_exists('status', $exception->errors()) ? 'INVALID_STATUS_TRANSITION' : 'VALIDATION_ERROR',
            ], 422);
        }

        return response()->json(['data' => (new ShipmentResource($updated->load(['carrier', 'origin', 'destination'])))->resolve($request)]);
    }

    public function exceptions(Request $request, int $shipment)
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('view', $record);

        return ShipmentExceptionResource::collection($record->exceptions()
            ->with('shipment')
            ->orderByDesc('detected_at')
            ->paginate(20));
    }

    public function storeException(Request $request, int $shipment): JsonResponse
    {
        $record = $this->findVisibleShipment($request, $shipment);
        Gate::authorize('update', $record);
        $data = $request->validate([
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::in(['LOW', 'MEDIUM', 'HIGH'])],
            'description' => ['required', 'string', 'max:5000'],
            'detected_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $exception = $this->exceptionService->create(
            $record,
            $request->user(),
            ExceptionType::from($data['type']),
            $data['severity'],
            $data['description'],
            isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : null,
        );

        return response()->json([
            'data' => (new ShipmentExceptionResource($exception->load('shipment')))->resolve($request),
        ], 201);
    }

    private function visibleShipments(Request $request): Builder
    {
        $query = Shipment::query();
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->getKey());
        }

        return $query;
    }

    private function findVisibleShipment(Request $request, int $shipment): Shipment
    {
        return $this->visibleShipments($request)->findOrFail($shipment);
    }
}
