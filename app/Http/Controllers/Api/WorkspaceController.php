<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function insights(Request $request, \App\Services\DeliveryInsightsService $insights): JsonResponse
    {
        $input = $request->validate(['days' => ['sometimes', 'integer', Rule::in([7, 30, 90])]]);
        return response()->json(['data' => $insights->forUser($request->user(), (int) ($input['days'] ?? 30))]);
    }

    public function summary(Request $request)
    {
        $query = Shipment::query();
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->id);
        }
        $ids = (clone $query)->select('id');
        $totalCargoValue = (float) DB::table('shipment_items')->whereIn('shipment_id', $ids)->sum('declared_value');
        $statusCounts = (clone $query)->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status');
        $bookings = [];
        if ($request->user()->role === UserRole::CUSTOMER) {
            $orders = \App\Models\ShipmentOrder::where('customer_id', $request->user()->id)->whereNull('shipment_id');
            $bookings = [
                'awaiting_schedule' => (clone $orders)->where('payment_status', 'PAID')->count(),
                'awaiting_payment' => (clone $orders)->where('payment_status', '!=', 'PAID')->where('payment_due_at', '>', now())->count(),
                'total' => $orders->count(),
            ];
        }
        return response()->json(['data' => [
            'bookings' => $bookings,
            'shipments' => (clone $query)->count(),
            'status_counts' => $statusCounts,
            'in_transit' => (clone $query)->where('status', 'IN_TRANSIT')->count(),
            'delivered' => (clone $query)->where('status', 'DELIVERED')->count(),
            'delayed' => (clone $query)->whereNotNull('eta_at')->whereColumn('eta_at', '>', 'expected_arrival_at')->count(),
            'open_exceptions' => ShipmentException::query()->whereIn('shipment_id', $ids)->where('status', '!=', 'RESOLVED')->count(),
            'unread_notifications' => $request->user()->notifications()->whereNull('read_at')->count(),
            'total_cargo_value' => $totalCargoValue,
        ]]);
    }

    public function operations(Request $request)
    {
        $query = Shipment::query();
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->id);
        }
        $shipments = (clone $query)->with([
            'origin:id,name,latitude,longitude,city,country,country_code',
            'destination:id,name,latitude,longitude,city,country,country_code',
            'carrier:id,name',
            'items:id,shipment_id,description,quantity,unit,declared_value',
            'exceptions' => fn ($q) => $q->where('status', '!=', 'RESOLVED')->orderByDesc('detected_at'),
            'trackingEvents' => fn ($q) => $q->with('location:id,name,latitude,longitude')->orderByDesc('occurred_at')->orderByDesc('id'),
        ])->orderByDesc('updated_at')->limit(200)->get();

        $counts = (clone $query)->select('status', DB::raw('COUNT(*) as count'))->groupBy('status')->pluck('count', 'status');
        $ids = (clone $query)->select('id');
        $exceptions = ShipmentException::query()->whereIn('shipment_id', $ids)->where('status', '!=', 'RESOLVED')
            ->with('shipment:id,shipment_number')->orderByDesc('detected_at')->limit(200)->get()
            ->map(fn ($x) => [
                'id' => $x->id,
                'shipment_id' => $x->shipment_id,
                'shipment_number' => $x->shipment?->shipment_number,
                'type' => $x->type->value,
                'severity' => $x->severity,
                'status' => $x->status->value,
                'description' => $x->description,
                'detected_at' => $x->detected_at?->toISOString(),
            ]);

        $carriers = (clone $query)->select('carrier_id', DB::raw('COUNT(*) as total'),
            DB::raw("SUM(CASE WHEN status = 'DELIVERED' THEN 1 ELSE 0 END) as delivered"),
            DB::raw("SUM(CASE WHEN status = 'DELIVERED' AND (eta_at IS NULL OR eta_at <= expected_arrival_at) THEN 1 ELSE 0 END) as on_time"))
            ->groupBy('carrier_id')->with('carrier:id,name')->orderByDesc('total')->limit(8)->get()
            ->map(fn ($x) => [
                'name' => $x->carrier?->name,
                'total' => $x->total,
                'delivered' => (int) $x->delivered,
                'on_time' => (int) $x->on_time,
            ]);

        return response()->json(['data' => [
            'status_counts' => $counts,
            'shipments' => $shipments->map(function ($shipment) {
                $event = $shipment->trackingEvents->first(fn ($x) => ($x->latitude ?? $x->location?->latitude) !== null
                    && ($x->longitude ?? $x->location?->longitude) !== null);
                $latestEvent = $shipment->trackingEvents->first();

                $totalDeclaredValue = (float) $shipment->items->sum('declared_value');
                $firstItem = $shipment->items->first();
                $departure = $shipment->expected_departure_at?->getTimestamp();
                $arrival = $shipment->expected_arrival_at?->getTimestamp();
                $illustrativeProgress = $shipment->is_demo && $shipment->status->value === 'IN_TRANSIT'
                    && $departure !== null && $arrival !== null && $arrival > $departure
                    ? max(0, min(0.95, (time() - $departure) / ($arrival - $departure))) : null;

                return [
                    'id' => $shipment->id,
                    'number' => $shipment->shipment_number,
                    'status' => $shipment->status->value,
                    'carrier' => $shipment->carrier?->name,
                    'cargo_type' => $shipment->cargo_type,
                    'transport_mode' => $shipment->transport_mode,
                    'is_demo' => (bool) $shipment->is_demo,
                    'illustrative_progress' => $illustrativeProgress,
                    'planned_route_points' => $shipment->mapRoute(),
                    'demo_route_points' => $shipment->is_demo ? $shipment->demo_route_points : null,
                    'origin' => $shipment->origin?->name,
                    'destination' => $shipment->destination?->name,
                    'origin_city' => $shipment->origin?->city,
                    'origin_country' => $shipment->origin?->country,
                    'destination_city' => $shipment->destination?->city,
                    'destination_country' => $shipment->destination?->country,
                    'origin_point' => $shipment->origin ? [(float) $shipment->origin->latitude, (float) $shipment->origin->longitude] : null,
                    'destination_point' => $shipment->destination ? [(float) $shipment->destination->latitude, (float) $shipment->destination->longitude] : null,
                    'expected_departure_at' => $shipment->expected_departure_at?->toISOString(),
                    'expected_arrival_at' => $shipment->expected_arrival_at?->toISOString(),
                    'eta_at' => $shipment->eta_at?->toISOString(),
                    'weight' => (float) $shipment->weight,
                    'volume' => (float) $shipment->volume,
                    'total_declared_value' => $totalDeclaredValue,
                    'commodity' => $firstItem?->description ?? $shipment->cargo_type,
                    'item_quantity' => $firstItem?->quantity,
                    'item_unit' => $firstItem?->unit,
                    'vehicle_name' => $shipment->vehicle_name,
                    'vehicle_identifier' => $shipment->vehicle_identifier,
                    'weather_condition' => $shipment->weather_condition,
                    'weather_temp_c' => $shipment->weather_temp_c !== null ? (float) $shipment->weather_temp_c : null,
                    'weather_impact' => $shipment->weather_impact,
                    'speed_kmh' => $shipment->speed_kmh,
                    'latitude' => $event?->latitude ?? $event?->location?->latitude ?? $shipment->origin?->latitude,
                    'longitude' => $event?->longitude ?? $event?->location?->longitude ?? $shipment->origin?->longitude,
                    'position_source' => $event ? 'tracking_event' : 'origin_fallback',
                    'position_at' => $event?->occurred_at?->toISOString(),
                    'position_location' => $event?->location?->name,
                    'latest_event_type' => $latestEvent?->event_type,
                    'latest_event_at' => $latestEvent?->occurred_at?->toISOString(),
                    'latest_event_location' => $latestEvent?->location?->name,
                    'latest_event_description' => $latestEvent?->description,
                    'is_delayed' => $shipment->eta_at && $shipment->expected_arrival_at && $shipment->eta_at->greaterThan($shipment->expected_arrival_at),
                    'delay_hours' => ($shipment->eta_at && $shipment->expected_arrival_at && $shipment->eta_at->greaterThan($shipment->expected_arrival_at))
                        ? (int) ceil($shipment->expected_arrival_at->diffInRealHours($shipment->eta_at))
                        : 0,
                    'active_exception' => $shipment->exceptions->first() ? [
                        'type' => $shipment->exceptions->first()->type->value,
                        'severity' => $shipment->exceptions->first()->severity,
                        'description' => $shipment->exceptions->first()->description,
                    ] : null,
                ];
            }),
            'exceptions' => $exceptions,
            'carriers' => $carriers,
            'coverage' => [
                'returned_shipments' => $shipments->count(),
                'shipment_limit' => 200,
                'position_note' => 'Shipment positions are CargoTrace records; origin fallback is not a live position.',
            ],
        ]]);
    }

    public function users(Request $request)
    {
        $this->administrator($request);
        $data = $request->validate(['search' => ['sometimes', 'string', 'max:100'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        return User::query()->when($data['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')->paginate($data['per_page'] ?? 20)
            ->through(fn (User $user) => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value, 'is_active' => $user->is_active]);
    }

    public function saveUser(Request $request, ?User $user = null)
    {
        $this->administrator($request);
        $data = $request->validate([
            'name' => [$user ? 'sometimes' : 'required', 'string', 'max:255'],
            'email' => [$user ? 'sometimes' : 'required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'sometimes' : 'required', 'string', 'min:12'],
            'role' => [$user ? 'sometimes' : 'required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($user?->id === $request->user()->id && (array_key_exists('is_active', $data) && ! $data['is_active'] || isset($data['role']) && $data['role'] !== UserRole::ADMINISTRATOR->value)) {
            return response()->json(['message' => 'You cannot remove your own administrator access.', 'code' => 'VALIDATION_ERROR'], 422);
        }
        $result = DB::transaction(function () use ($request, $user, $data) {
            $before = $user?->only(['name', 'email', 'role', 'is_active']);
            if (isset($data['password'])) $data['password'] = Hash::make($data['password']);
            $record = $user ?? new User;
            $record->fill($data)->save();
            AuditLog::query()->create(['actor_id' => $request->user()->id, 'action' => $user ? 'user.updated' : 'user.created',
                'auditable_type' => User::class, 'auditable_id' => $record->id,
                'before_data' => $before, 'after_data' => $record->only(['name', 'email', 'role', 'is_active']),
                'created_at' => now()]);
            return $record;
        });
        return response()->json(['data' => ['id' => $result->id, 'name' => $result->name, 'email' => $result->email, 'role' => $result->role->value, 'is_active' => $result->is_active]], $user ? 200 : 201);
    }

    public function audits(Request $request)
    {
        $this->administrator($request);
        return AuditLog::query()->with('actor:id,name')->orderByDesc('created_at')->orderByDesc('id')->paginate(20)
            ->through(fn (AuditLog $log) => ['id' => $log->id, 'action' => $log->action, 'actor' => $log->actor?->name, 'entity' => class_basename($log->auditable_type), 'created_at' => $log->created_at?->toISOString()]);
    }

    public function auditDetail(Request $request, int $audit): JsonResponse
    {
        $this->administrator($request);
        $log = AuditLog::query()->with('actor:id,name')->findOrFail($audit);

        return response()->json(['data' => [
            'id' => $log->id,
            'action' => $log->action,
            'actor' => $log->actor?->name,
            'entity' => class_basename($log->auditable_type),
            'auditable_id' => $log->auditable_id,
            'created_at' => $log->created_at?->toISOString(),
            'ip_address' => $log->ip_address,
            'before_data' => $log->before_data,
            'after_data' => $log->after_data,
        ]]);
    }

    private function administrator(Request $request): void
    {
        abort_unless($request->user()->role === UserRole::ADMINISTRATOR, 403);
    }
}
