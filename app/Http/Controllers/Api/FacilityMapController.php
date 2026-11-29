<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Integration\FacilityMapService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FacilityMapController extends Controller
{
    public function index(Request $request, FacilityMapService $facilities)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['ports', 'airports', 'land'])],
            'scope' => ['sometimes', Rule::in(['overview'])],
            'south' => ['required_unless:scope,overview', 'numeric', 'between:-90,90'],
            'west' => ['required_unless:scope,overview', 'numeric', 'between:-180,180'],
            'north' => ['required_unless:scope,overview', 'numeric', 'between:-90,90'],
            'east' => ['required_unless:scope,overview', 'numeric', 'between:-180,180'],
        ]);
        if (($data['scope'] ?? null) === 'overview') {
            return response()->json(['data' => $facilities->overview($data['type']),
                'source' => 'CargoTrace reference locations']);
        }
        $box = array_map(fn ($key) => (float) $data[$key], ['south', 'west', 'north', 'east']);
        if ($box[0] >= $box[2] || $box[1] >= $box[3] || $box[2] - $box[0] > 3 || $box[3] - $box[1] > 4) {
            throw ValidationException::withMessages(['bounds' => 'Zoom in before loading facilities; maximum viewport is 3° latitude by 4° longitude.']);
        }
        $references = collect($facilities->overview($data['type']))
            ->filter(fn (array $item) => $item['latitude'] >= $box[0] && $item['latitude'] <= $box[2]
                && $item['longitude'] >= $box[1] && $item['longitude'] <= $box[3]);
        $items = $facilities->within($data['type'], $box);
        if ($items === null) {
            $items = [];
        }
        return response()->json(['data' => $references->concat($items)->values()->all(),
            'source' => 'CargoTrace reference locations / OpenStreetMap',
            'note' => 'Reference locations and up to 120 OpenStreetMap facilities in the viewport; positions are not live telemetry.']);
    }
}
