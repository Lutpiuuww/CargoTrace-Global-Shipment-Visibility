<?php

namespace App\Services\Integration;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    public function current(float $latitude, float $longitude): ?array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(4)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,precipitation,wind_speed_10m,weather_code',
                    'timezone' => 'UTC',
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }
        $current = $response->json('current');
        if (! is_array($current) || ! is_string($current['time'] ?? null)
            || ! is_numeric($current['temperature_2m'] ?? null)
            || ! is_numeric($current['precipitation'] ?? null)
            || ! is_numeric($current['wind_speed_10m'] ?? null)
            || ! is_numeric($current['weather_code'] ?? null)) {
            return null;
        }

        return [
            'source' => 'Open-Meteo', 'observed_at' => $current['time'].'Z',
            'temperature_c' => (float) $current['temperature_2m'],
            'precipitation_mm' => (float) $current['precipitation'],
            'wind_speed_kmh' => (float) $current['wind_speed_10m'],
            'weather_code' => (int) $current['weather_code'],
        ];
    }
}
