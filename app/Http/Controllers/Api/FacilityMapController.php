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
            'south' => ['required', 'numeric', 'between:-90,90'],
            'west' => ['required', 'numeric', 'between:-180,180'],
            'north' => ['required', 'numeric', 'between:-90,90'],
            'east' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $box = array_map(fn ($key) => (float) $data[$key], ['south', 'west', 'north', 'east']);
        if ($box[0] >= $box[2] || $box[1] >= $box[3] || $box[2] - $box[0] > 3 || $box[3] - $box[1] > 4) {
            throw ValidationException::withMessages(['bounds' => 'Zoom in before loading facilities; maximum viewport is 3° latitude by 4° longitude.']);
        }
        $items = $facilities->within($data['type'], $box);
        if ($items === null) {
            return response()->json(['message' => 'Facility map data is temporarily unavailable.', 'code' => 'EXTERNAL_API_UNAVAILABLE'], 503);
        }
        return response()->json(['data' => $items, 'source' => 'OpenStreetMap / Overpass',
            'note' => 'Up to 120 mapped facilities in the viewport; coverage and positions are community maintained, not live vehicle telemetry.']);
    }
}
