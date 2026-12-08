<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class TransportRoutes
{
    private static array $datasets = [];

    private static function dataset(string $name): array
    {
        return self::$datasets[$name] ??= json_decode(file_get_contents(resource_path("data/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function distance(array $a, array $b): float
    {
        $h = sin(deg2rad($a[0] - $b[0]) / 2) ** 2
            + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin(deg2rad($a[1] - $b[1]) / 2) ** 2;
        return 2 * asin(sqrt(min(1, $h)));
    }

    private static function airport(Location $location): ?array
    {
        if (preg_match('/airport|bandara|aéroport/i', $location->name)) {
            return [(float) $location->latitude, (float) $location->longitude];
        }
        $best = null;
        $limit = 180 / 6371;
        foreach (self::dataset('airports')[strtoupper($location->country_code ?? '')] ?? [] as $airport) {
            $point = [$airport[2], $airport[3]];
            $distance = self::distance([$location->latitude, $location->longitude], $point);
            if ($distance < $limit) {
                $best = $point;
                $limit = $distance;
            }
        }
        return $best;
    }

    public static function air(Location $origin, Location $destination): array
    {
        $a = self::airport($origin);
        $b = self::airport($destination);
        if (!$a || !$b || ($angle = self::distance($a, $b)) < 0.000001) return [];
        $vector = static fn ($p) => [cos(deg2rad($p[0])) * cos(deg2rad($p[1])), cos(deg2rad($p[0])) * sin(deg2rad($p[1])), sin(deg2rad($p[0]))];
        $start = $vector($a);
        $end = $vector($b);
        $steps = max(8, (int) ceil(rad2deg($angle)));
        $route = [];
        for ($i = 0; $i <= $steps; $i++) {
            $f = $i / $steps;
            $v = array_map(fn ($x, $y) => sin((1-$f)*$angle)*$x + sin($f*$angle)*$y, $start, $end);
            $route[] = [round(rad2deg(atan2($v[2], hypot($v[0], $v[1]))), 5), round(rad2deg(atan2($v[1], $v[0])), 5)];
        }
        return $route;
    }

    public static function sea(Location $origin, Location $destination): array
    {
        $key = 'sea-network-v1:'.sha1(implode(',', [$origin->latitude, $origin->longitude, $destination->latitude, $destination->longitude]));
        return Cache::remember($key, now()->addDays(30), static function () use ($origin, $destination) {
            $nodes = self::dataset('maritime');
            $nearest = static function (Location $location) use ($nodes) {
                $best = null;
                $limit = 100 / 6371;
                foreach ($nodes as $id => $node) {
                    $distance = self::distance([$location->latitude, $location->longitude], $node);
                    if ($distance < $limit) {
                        $limit = $distance;
                        $best = $id;
                    }
                }
                return $best;
            };
            $start = $nearest($origin);
            $end = $nearest($destination);
            if ($start === null || $end === null || $start === $end) return [];
            $queue = new \SplPriorityQueue();
            $queue->insert($start, 0);
            $distances = [$start => 0];
            $parents = [];
            $visited = [];
            while (!$queue->isEmpty()) {
                $id = $queue->extract();
                if ($id === $end) break;
                if (isset($visited[$id])) continue;
                $visited[$id] = true;
                foreach ($nodes[$id][2] as [$neighbor, $km]) {
                    $total = $distances[$id] + $km;
                    if ($total >= ($distances[$neighbor] ?? INF)) continue;
                    $distances[$neighbor] = $total;
                    $parents[$neighbor] = $id;
                    $queue->insert($neighbor, -$total);
                }
            }
            if (!isset($parents[$end])) return [];
            $route = [];
            for ($id = $end; ; $id = $parents[$id]) {
                $route[] = [$nodes[$id][0], $nodes[$id][1]];
                if ($id === $start) break;
            }
            return array_reverse($route);
        });
    }

    public static function road(Location $origin, Location $destination, bool $fetch): array
    {
        $coordinates = "$origin->longitude,$origin->latitude;$destination->longitude,$destination->latitude";
        $key = 'road-geometry:'.sha1($coordinates);
        $cached = Cache::get($key);
        if (is_array($cached) || !$fetch) return $cached ?? [];
        try {
            $response = Http::connectTimeout(2)->timeout(6)->get("https://router.project-osrm.org/route/v1/driving/$coordinates", [
                'overview' => 'simplified', 'geometries' => 'geojson', 'radiuses' => '2000;2000',
            ]);
            $route = $response->successful() ? $response->json('routes.0.geometry.coordinates', []) : [];
            $points = array_map(fn ($p) => [$p[1], $p[0]], $route);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $points = [];
        }
        Cache::put($key, $points, $points ? now()->addDays(30) : now()->addMinutes(2));
        return $points;
    }
}
