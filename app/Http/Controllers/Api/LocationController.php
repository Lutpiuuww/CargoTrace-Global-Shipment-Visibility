<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(private readonly MasterDataService $masterData)
    {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Location::class);
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'is_active' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(['name', 'city', 'country_code', 'created_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = Location::query();
        if (isset($filters['search'])) {
            $query->where(fn ($query) => $query->where('name', 'like', '%'.$filters['search'].'%')->orWhere('city', 'like', '%'.$filters['search'].'%')->orWhere('country', 'like', '%'.$filters['search'].'%'));
        }
        if (isset($filters['country_code'])) {
            $query->where('country_code', strtoupper($filters['country_code']));
        }
        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return LocationResource::collection($query
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)->withQueryString());
    }

    public function show(Location $location): LocationResource
    {
        Gate::authorize('view', $location);

        return new LocationResource($location);
    }

    public function store(LocationRequest $request): JsonResponse
    {
        $location = $this->masterData->save(new Location, $request->validated(), $request->user());

        return (new LocationResource($location))->response()->setStatusCode(201);
    }

    public function update(LocationRequest $request, Location $location): LocationResource
    {
        return new LocationResource($this->masterData->save($location, $request->validated(), $request->user()));
    }

    public function destroy(Request $request, Location $location): Response
    {
        $this->masterData->deactivate($location, $request->user());

        return response()->noContent();
    }
}
