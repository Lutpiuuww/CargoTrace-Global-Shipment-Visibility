<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\ShipmentException;
use App\Services\ShipmentExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShipmentExceptionController extends Controller
{
    public function __construct(private readonly ShipmentExceptionService $exceptionService)
    {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', ShipmentException::class);

        $filters = $request->validate([
            'status' => ['sometimes', Rule::enum(ExceptionStatus::class)],
            'type' => ['sometimes', Rule::enum(ExceptionType::class)],
            'severity' => ['sometimes', 'string', 'max:30'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = ShipmentException::query()->whereHas('shipment')->with('shipment');
        foreach (['status', 'type', 'severity'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return ShipmentExceptionResource::collection($query
            ->orderByDesc('detected_at')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString());
    }

    public function show(Request $request, int $exception): ShipmentExceptionResource
    {
        $record = ShipmentException::query()->whereHas('shipment')->with('shipment')->findOrFail($exception);
        if ($request->user()->role === UserRole::CUSTOMER && (int) $record->shipment->customer_id !== (int) $request->user()->getKey()) {
            abort(404);
        }
        Gate::authorize('view', $record);

        return new ShipmentExceptionResource($record);
    }

    public function update(Request $request, int $exception): JsonResponse
    {
        $record = ShipmentException::query()->whereHas('shipment')->findOrFail($exception);
        Gate::authorize('update', $record);

        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(ExceptionStatus::class)],
            'severity' => ['sometimes', 'required', Rule::in(['LOW', 'MEDIUM', 'HIGH'])],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
        ]);

        if ($data === []) {
            throw ValidationException::withMessages(['exception' => 'Provide at least one field to update.']);
        }
        if (isset($data['status'])) {
            $data['status'] = ExceptionStatus::from($data['status']);
        }

        try {
            $updated = $this->exceptionService->update($record, $request->user(), $data);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'The exception update is invalid.',
                'errors' => $exception->errors(),
                'code' => isset($data['status']) ? 'INVALID_EXCEPTION_TRANSITION' : 'VALIDATION_ERROR',
            ], 422);
        }

        return response()->json([
            'data' => (new ShipmentExceptionResource($updated->load('shipment')))->resolve($request),
        ]);
    }
}
