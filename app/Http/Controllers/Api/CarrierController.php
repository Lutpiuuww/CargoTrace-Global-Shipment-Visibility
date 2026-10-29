<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CarrierController extends Controller
{
    public function __construct(private readonly MasterDataService $masterData)
    {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Carrier::class);
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(['name', 'code', 'created_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = Carrier::query();
        if (isset($filters['search'])) {
            $query->where(fn ($query) => $query->where('name', 'like', '%'.$filters['search'].'%')->orWhere('code', 'like', '%'.$filters['search'].'%'));
        }
        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return CarrierResource::collection($query
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)->withQueryString());
    }

    public function show(Carrier $carrier): CarrierResource
    {
        Gate::authorize('view', $carrier);

        return new CarrierResource($carrier);
    }

    public function store(CarrierRequest $request): JsonResponse
    {
        $carrier = $this->masterData->save(new Carrier, $request->validated(), $request->user());

        return (new CarrierResource($carrier))->response()->setStatusCode(201);
    }

    public function update(CarrierRequest $request, Carrier $carrier): CarrierResource
    {
        return new CarrierResource($this->masterData->save($carrier, $request->validated(), $request->user()));
    }

    public function destroy(Request $request, Carrier $carrier): Response
    {
        $this->masterData->deactivate($carrier, $request->user());

        return response()->noContent();
    }
}
