<?php

namespace App\Services\Integration;

use App\Models\Location;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FacilityMapService
{
    public function overview(string $type): array
    {
        $configured = collect(config('map_facilities.'.$type, []))->map(fn (array $row, int $index) => [
            'id' => 'reference/'.$type.'/'.$index,
            'type' => $type,
            'name' => $row[0],
            'latitude' => (float) $row[1],
            'longitude' => (float) $row[2],
            'source' => 'CargoTrace reference location',
        ]);

        $patterns = match ($type) {
            'ports' => ['port', 'pelabuhan', 'harbour', 'harbor'],
            'airports' => ['airport', 'bandara', 'airfield'],
            'land' => ['logistik', 'logistics', 'cargo hub', 'kargo', 'warehouse', 'depo', 'depot', 'distribution', 'distribusi', 'kawasan industri'],
        };

        $stored = Location::query()->where('is_active', true)
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->get(['id', 'name', 'latitude', 'longitude'])
            ->filter(fn (Location $location) => collect($patterns)->contains(fn (string $pattern) => str_contains(mb_strtolower($location->name), $pattern)))
            ->map(fn (Location $location) => [
                'id' => 'location/'.$location->id,
                'type' => $type,
                'name' => $location->name,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'source' => 'CargoTrace location record',
            ]);

        return $configured->concat($stored)
            ->unique(fn (array $item) => strtolower($item['name']))
            ->values()->all();
    }

    public function within(string $type, array $box): ?array
    {
        $key = 'facilities:'.$type.':'.implode(':', array_map(fn ($n) => round((float) $n, 2), $box));
        return Cache::remember($key, now()->addHours(24), function () use ($type, $box) {
            $tag = match ($type) {
                'ports' => '["harbour"="yes"]',
                'airports' => '["aeroway"="aerodrome"]',
                'land' => '["building"="warehouse"]',
            };
            $bbox = implode(',', $box);
            $query = '[out:json][timeout:15];nwr'.$tag.'('.$bbox.');out center 120;';
            try {
                $response = Http::acceptJson()->timeout(20)->connectTimeout(4)
                    ->withHeaders(['User-Agent' => 'CargoTrace UAS Map/1.0 (local educational project)'])
                    ->asForm()->post(config('services.overpass.url'), ['data' => $query]);
            } catch (ConnectionException) {
                return null;
            }
            if (! $response->successful() || ! is_array($response->json('elements'))) {
                return null;
            }
            return collect($response->json('elements'))->map(function ($element) use ($type) {
                $lat = $element['lat'] ?? $element['center']['lat'] ?? null;
                $lon = $element['lon'] ?? $element['center']['lon'] ?? null;
                if (! is_numeric($lat) || ! is_numeric($lon)) return null;
                return ['id' => $element['type'].'/'.$element['id'], 'type' => $type,
                    'name' => $element['tags']['name'] ?? $element['tags']['ref'] ?? null,
                    'latitude' => (float) $lat, 'longitude' => (float) $lon,
                    'source' => 'OpenStreetMap / Overpass'];
            })->filter()->values()->all();
        });
    }
}
