<?php

namespace Database\Seeders;

use App\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InternationalShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $actor = DB::table('users')->whereIn('role', ['ADMINISTRATOR', 'LOGISTICS_OPERATOR'])
            ->where('is_active', true)->orderBy('id')->value('id');
        $preferredEmail = trim((string) env('SHOWCASE_CUSTOMER_EMAIL', ''));
        $customers = DB::table('users')->where('role', 'CUSTOMER')->where('is_active', true);
        $customer = $preferredEmail !== '' ? (clone $customers)->where('email', $preferredEmail)->value('id') : null;
        $customer ??= (clone $customers)->orderByDesc('id')->value('id');
        if (! $actor || ! $customer) {
            $this->command?->warn('International showcase skipped: an active customer and staff account are required.');
            return;
        }

        $this->call(GlobalNetworkSeeder::class);
        $routes = [
            ['CT-GLOBAL-SEA-01', 'SEA', 'Port of Rotterdam', 'Port of Tanjung Priok',
                [[49,-5],[37,-10],[36,-5],[35,15],[31,32],[13,43],[6,79],[5,94],[2,102],[-2,106]],
                'Industrial machinery and spare parts', 18000, 32, .78, 30],
            ['CT-GLOBAL-SEA-02', 'SEA', 'Port of Busan', 'Port of Tanjung Perak',
                [[32,127],[25,124],[18,120],[12,115],[5,110],[-1,108],[-5,111]],
                'Electronic components', 12500, 17, .62, 32],
            ['CT-GLOBAL-AIR-01', 'AIR', 'Incheon International Airport', 'Soekarno-Hatta International Airport',
                [[32,124],[24,119],[16,113],[8,108],[1,105]],
                'Medical instruments', 2600, 2, .65, 780],
            ['CT-GLOBAL-SEA-03', 'SEA', 'Port of Makassar', 'Port of Singapore',
                [[-2,118],[1,117],[3,113],[3,108]],
                'Processed cocoa and coffee', 9200, 9, .45, 29],
            ['CT-GLOBAL-AIR-02', 'AIR', 'Soekarno-Hatta International Airport', 'Heathrow Airport',
                [[4,100],[13,81],[24,57],[36,33],[47,11]],
                'Aerospace components', 1900, 2, .40, 820],
            ['CT-GLOBAL-AIR-03', 'AIR', 'Heathrow Airport', 'John F. Kennedy International Airport',
                [[52,-11],[51,-31],[47,-52],[43,-68]],
                'Pharmaceutical supplies', 2100, 2, .55, 790],
            ['CT-GLOBAL-SEA-04', 'SEA', 'Port of Santos', 'Port of Vancouver',
                [[-12,-36],[1,-46],[9,-57],[14,-73],[10,-80],[8,-79],[8,-83],[20,-109],[38,-126]],
                'Agricultural equipment', 16000, 28, .30, 31],
            ['CT-GLOBAL-SEA-05', 'SEA', 'Jebel Ali Port', 'Port of Melbourne',
                [[18,63],[6,79],[-9,100],[-25,111],[-37,117],[-40,130],[-39,141]],
                'Automotive parts', 14000, 24, .48, 31],
            ['CT-GLOBAL-LAND-01', 'LAND', 'Kuala Lumpur logistics hub', 'Singapore logistics hub',
                [[2.91,101.70],[2.49,102.01],[2.16,102.29],[1.73,103.55],[1.47,103.77]],
                'Consumer goods', 3500, 1, .62, 65],
        ];

        DB::transaction(function () use ($routes, $actor, $customer): void {
            $now = CarbonImmutable::now('UTC');
            $locations = DB::table('locations')->whereIn('name', array_unique(array_merge(
                array_column($routes, 2), array_column($routes, 3)
            )))->get()->keyBy('name');
            foreach (['AIR' => ['CTSA', 'CargoTrace Sample Air'], 'SEA' => ['CTSO', 'CargoTrace Sample Ocean'],
                'LAND' => ['CTSL', 'CargoTrace Sample Road']] as $mode => [$code, $name]) {
                $carriers[$mode] = DB::table('carriers')->where('code', $code)->value('id')
                    ?? DB::table('carriers')->insertGetId(['code' => $code, 'name' => $name,
                        'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }

            foreach ($routes as [$number, $mode, $originName, $destinationName, $via, $cargo, $weight, $days, $progress, $speed]) {
                if (Shipment::withTrashed()->where('shipment_number', $number)->exists()) continue;
                $origin = $locations->get($originName);
                $destination = $locations->get($destinationName);
                if (! $origin || ! $destination) throw new \RuntimeException('A showcase reference location is missing.');
                $departure = $now->subHours((int) round($days * 24 * $progress));
                $arrival = $departure->addDays($days);
                $points = array_merge([[(float) $origin->latitude, (float) $origin->longitude]], $via,
                    [[(float) $destination->latitude, (float) $destination->longitude]]);
                $id = DB::table('shipments')->insertGetId([
                    'shipment_number' => $number, 'customer_id' => $customer, 'carrier_id' => $carriers[$mode],
                    'origin_location_id' => $origin->id, 'destination_location_id' => $destination->id,
                    'cargo_type' => $cargo, 'transport_mode' => $mode, 'is_demo' => true,
                    'demo_route_points' => json_encode($points, JSON_THROW_ON_ERROR),
                    'vehicle_name' => match ($mode) {'AIR' => 'Cargo aircraft', 'SEA' => 'Container vessel', default => 'Freight truck'},
                    'vehicle_identifier' => $number, 'speed_kmh' => $speed,
                    'weight' => $weight, 'volume' => round($weight / 250, 2),
                    'expected_departure_at' => $departure, 'expected_arrival_at' => $arrival,
                    'eta_at' => $arrival, 'status' => 'IN_TRANSIT',
                    'created_at' => $departure, 'updated_at' => $now,
                ]);
                DB::table('shipment_items')->insert([
                    'shipment_id' => $id, 'description' => $cargo, 'quantity' => 1,
                    'unit' => 'consignment', 'declared_value' => $weight * 125000,
                    'created_at' => $departure, 'updated_at' => $departure,
                ]);
                DB::table('tracking_events')->insert([
                    'shipment_id' => $id, 'created_by' => $actor, 'event_type' => 'IN_TRANSIT',
                    'occurred_at' => $departure, 'location_id' => $origin->id,
                    'latitude' => $origin->latitude, 'longitude' => $origin->longitude,
                    'description' => 'Illustrative shipment scenario: departure from '.$origin->city
                        .' toward '.$destination->city.'. Subsequent vehicle movement is estimated, not recorded GPS.',
                    'is_exception' => false, 'created_at' => $departure, 'updated_at' => $departure,
                ]);
                DB::table('audit_logs')->insert([
                    'actor_id' => $actor, 'action' => 'seed.international_showcase.created',
                    'auditable_type' => Shipment::class, 'auditable_id' => $id,
                    'after_data' => json_encode(['shipment_number' => $number, 'is_demo' => true], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                ]);
            }
        });
    }
}
