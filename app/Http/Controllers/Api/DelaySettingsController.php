<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DelaySettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DelaySettingsController extends Controller
{
    public function __construct(private readonly DelaySettingsService $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->settings->thresholds()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'low_max_hours' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'medium_max_hours' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
        ]);

        return response()->json(['data' => $this->settings->update($request->user(),
            (float) $data['low_max_hours'], (float) $data['medium_max_hours'])]);
    }
}
