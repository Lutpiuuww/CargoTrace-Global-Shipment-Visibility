<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function summary(Request $request)
    {
        $query = Shipment::query();
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->id);
        }
        $ids = (clone $query)->select('id');
        return response()->json(['data' => [
            'shipments' => (clone $query)->count(),
            'in_transit' => (clone $query)->where('status', 'IN_TRANSIT')->count(),
            'delivered' => (clone $query)->where('status', 'DELIVERED')->count(),
            'delayed' => (clone $query)->whereNotNull('eta_at')->whereColumn('eta_at', '>', 'expected_arrival_at')->count(),
            'open_exceptions' => ShipmentException::query()->whereIn('shipment_id', $ids)->where('status', '!=', 'RESOLVED')->count(),
            'unread_notifications' => $request->user()->notifications()->whereNull('read_at')->count(),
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

    private function administrator(Request $request): void
    {
        abort_unless($request->user()->role === UserRole::ADMINISTRATOR, 403);
    }
}
