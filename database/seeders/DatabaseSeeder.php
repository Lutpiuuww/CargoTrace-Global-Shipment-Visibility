<?php

namespace Database\Seeders;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('SEED_DEMO_PASSWORD', '');
        if (strlen($password) < 12) {
            throw new RuntimeException('Set SEED_DEMO_PASSWORD to at least 12 characters before seeding demo users.');
        }

        DB::transaction(function () use ($password): void {
            $anchor = CarbonImmutable::now('UTC')->startOfDay();
            $users = $this->users($password, $anchor);
            $carriers = $this->carriers($anchor);
            $locations = $this->locations($anchor);

            for ($number = 1; $number <= 30; $number++) {
                $shipmentNumber = sprintf('CT-2026-%04d', $number);
                if (DB::table('shipments')->where('shipment_number', $shipmentNumber)->exists()) {
                    continue;
                }

                $status = $this->status($number);
                [$origin, $destination] = $this->route($number, $locations);
                $operator = $users['operators'][($number - 1) % 3];
                $customer = $users['customers'][($number - 1) % 8];
                $departure = match ($status) {
                    'CREATED' => $anchor->addDays(2),
                    'BOOKED' => $anchor->addDay(),
                    'PICKED_UP' => $anchor->subDay(),
                    'IN_TRANSIT' => $anchor->subDays(8),
                    'DELIVERED' => $anchor->subDays(12),
                };
                $arrival = $departure->addDays(10);
                $delayHours = [1 => 12, 3 => 48, 20 => 3, 21 => 30][$number] ?? 0;
                $createdAt = $anchor->subDays(16);
                $shipmentId = DB::table('shipments')->insertGetId([
                    'shipment_number' => $shipmentNumber,
                    'customer_id' => $customer,
                    'carrier_id' => $carriers[($number - 1) % 6],
                    'origin_location_id' => $origin['id'],
                    'destination_location_id' => $destination['id'],
                    'cargo_type' => ['Electronic components', 'Textile rolls', 'Machine parts', 'Packaged coffee', 'Medical supplies', 'Automotive components'][($number - 1) % 6],
                    'weight' => 600 + $number * 25.5,
                    'volume' => 8 + $number * 0.4,
                    'expected_departure_at' => $departure,
                    'expected_arrival_at' => $arrival,
                    'eta_at' => $arrival->addHours($delayHours),
                    'status' => $status,
                    'created_at' => $createdAt,
                    'updated_at' => $anchor,
                ]);
                $this->audit($operator, 'seed.shipment.created', Shipment::class, $shipmentId, ['shipment_number' => $shipmentNumber, 'status' => $status], $createdAt);

                for ($item = 1; $item <= 2; $item++) {
                    $itemId = DB::table('shipment_items')->insertGetId([
                        'shipment_id' => $shipmentId,
                        'description' => 'Synthetic cargo batch '.$item,
                        'quantity' => $number + $item,
                        'unit' => 'carton',
                        'declared_value' => ($number + $item) * 125,
                        'sku' => sprintf('DEMO-%04d-%02d', $number, $item),
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                    $this->audit($operator, 'seed.shipment_item.created', ShipmentItem::class, $itemId, ['shipment_id' => $shipmentId], $createdAt);
                }

                $this->events($shipmentId, $number, $status, $operator, $origin, $destination, $locations, $anchor);
                $this->notification($customer, $shipmentId, 'STATUS_UPDATED', 'Shipment '.$status, $shipmentNumber.' is currently '.$status.'.', $anchor);
                $this->exception($shipmentId, $number, $status, $operator, $customer, $anchor);
            }
        });
    }

    private function users(string $password, CarbonImmutable $anchor): array
    {
        $result = ['operators' => [], 'customers' => []];
        $definitions = [['email' => 'admin@cargotrace.test', 'role' => 'ADMINISTRATOR', 'name' => 'CargoTrace Administrator']];
        foreach (range(1, 3) as $index) {
            $definitions[] = ['email' => ($index === 1 ? 'operator' : 'operator'.$index).'@cargotrace.test', 'role' => 'LOGISTICS_OPERATOR', 'name' => 'CargoTrace Operator '.$index];
        }
        foreach (range(1, 8) as $index) {
            $definitions[] = ['email' => ($index === 1 ? 'customer' : 'customer'.$index).'@cargotrace.test', 'role' => 'CUSTOMER', 'name' => 'CargoTrace Customer '.$index];
        }
        $hash = Hash::make($password);
        foreach ($definitions as $definition) {
            $existing = DB::table('users')->where('email', $definition['email'])->first();
            if ($existing !== null && $existing->role !== $definition['role']) {
                throw new RuntimeException('Demo email '.$definition['email'].' already belongs to a different role; seeding was rolled back.');
            }
            $id = $existing?->id ?? DB::table('users')->insertGetId($definition + [
                'password' => $hash, 'is_active' => true, 'email_verified_at' => $anchor,
                'created_at' => $anchor->subDays(20), 'updated_at' => $anchor->subDays(20),
            ]);
            if ($definition['role'] === 'ADMINISTRATOR') {
                $result['admin'] = $id;
            } else {
                $result[$definition['role'] === 'CUSTOMER' ? 'customers' : 'operators'][] = $id;
            }
        }

        return $result;
    }

    private function carriers(CarbonImmutable $anchor): array
    {
        $ids = [];
        foreach ([['Meridian Ocean Lines', 'MOLX'], ['Atlas Freight Network', 'ATFX'], ['BlueHarbor Logistics', 'BHLX'], ['Northstar Cargo Group', 'NSCX'], ['Pacific Bridge Transport', 'PBTX'], ['GlobalGate Express', 'GGEX']] as [$name, $code]) {
            $ids[] = DB::table('carriers')->where('code', $code)->value('id') ?? DB::table('carriers')->insertGetId([
                'name' => $name, 'code' => $code, 'is_active' => true, 'created_at' => $anchor->subDays(20), 'updated_at' => $anchor->subDays(20),
            ]);
        }

        return $ids;
    }

    private function locations(CarbonImmutable $anchor): array
    {
        $definitions = [
            ['Jakarta', 'Jakarta', 'Indonesia', 'ID', -6.2088, 106.8456, 'Asia/Jakarta'],
            ['Singapore', 'Singapore', 'Singapore', 'SG', 1.3521, 103.8198, 'Asia/Singapore'],
            ['Port Klang', 'Port Klang', 'Malaysia', 'MY', 3.0000, 101.4000, 'Asia/Kuala_Lumpur'],
            ['Dubai', 'Dubai', 'United Arab Emirates', 'AE', 25.2048, 55.2708, 'Asia/Dubai'],
            ['Mumbai', 'Mumbai', 'India', 'IN', 19.0760, 72.8777, 'Asia/Kolkata'],
            ['Rotterdam', 'Rotterdam', 'Netherlands', 'NL', 51.9244, 4.4777, 'Europe/Amsterdam'],
            ['Hamburg', 'Hamburg', 'Germany', 'DE', 53.5511, 9.9937, 'Europe/Berlin'],
            ['London', 'London', 'United Kingdom', 'GB', 51.5074, -0.1278, 'Europe/London'],
            ['Los Angeles', 'Los Angeles', 'United States', 'US', 34.0522, -118.2437, 'America/Los_Angeles'],
            ['Long Beach', 'Long Beach', 'United States', 'US', 33.7701, -118.1937, 'America/Los_Angeles'],
            ['New York', 'New York', 'United States', 'US', 40.7128, -74.0060, 'America/New_York'],
            ['Vancouver', 'Vancouver', 'Canada', 'CA', 49.2827, -123.1207, 'America/Vancouver'],
            ['Shanghai', 'Shanghai', 'China', 'CN', 31.2304, 121.4737, 'Asia/Shanghai'],
            ['Shenzhen', 'Shenzhen', 'China', 'CN', 22.5431, 114.0579, 'Asia/Shanghai'],
            ['Tokyo', 'Tokyo', 'Japan', 'JP', 35.6762, 139.6503, 'Asia/Tokyo'],
            ['Busan', 'Busan', 'South Korea', 'KR', 35.1796, 129.0756, 'Asia/Seoul'],
            ['Sydney', 'Sydney', 'Australia', 'AU', -33.8688, 151.2093, 'Australia/Sydney'],
            ['Melbourne', 'Melbourne', 'Australia', 'AU', -37.8136, 144.9631, 'Australia/Melbourne'],
            ['Santos', 'Santos', 'Brazil', 'BR', -23.9608, -46.3336, 'America/Sao_Paulo'],
            ['Cape Town', 'Cape Town', 'South Africa', 'ZA', -33.9249, 18.4241, 'Africa/Johannesburg'],
            ['Mombasa', 'Mombasa', 'Kenya', 'KE', -4.0435, 39.6682, 'Africa/Nairobi'],
            ['Istanbul', 'Istanbul', 'Türkiye', 'TR', 41.0082, 28.9784, 'Europe/Istanbul'],
            ['Singapore Changi Airport', 'Singapore', 'Singapore', 'SG', 1.3644, 103.9915, 'Asia/Singapore'],
            ['Frankfurt Airport', 'Frankfurt', 'Germany', 'DE', 50.0379, 8.5622, 'Europe/Berlin'],
        ];
        $result = [];
        foreach ($definitions as [$name, $city, $country, $countryCode, $latitude, $longitude, $timezone]) {
            $row = ['name' => $name, 'city' => $city, 'country' => $country, 'country_code' => $countryCode, 'latitude' => $latitude, 'longitude' => $longitude, 'timezone' => $timezone];
            $existing = DB::table('locations')->where('name', $name)->where('country_code', $countryCode)->first();
            $result[$name] = $existing !== null ? (array) $existing : $row + [
                'id' => DB::table('locations')->insertGetId($row + ['is_active' => true, 'created_at' => $anchor->subDays(20), 'updated_at' => $anchor->subDays(20)]),
            ];
        }

        return $result;
    }

    private function status(int $number): string
    {
        return match (true) {
            $number >= 5 && $number <= 9 => 'CREATED',
            $number >= 10 && $number <= 14 => 'BOOKED',
            $number >= 15 && $number <= 19 => 'PICKED_UP',
            $number === 2 || $number >= 25 => 'DELIVERED',
            default => 'IN_TRANSIT',
        };
    }

    private function route(int $number, array $locations): array
    {
        $names = array_keys($locations);
        [$origin, $destination] = match ($number) {
            1 => ['Jakarta', 'Rotterdam'], 2 => ['Tokyo', 'Los Angeles'],
            3 => ['Shanghai', 'Rotterdam'], 4 => ['Singapore', 'Sydney'], 5 => ['Mumbai', 'Dubai'],
            default => [$names[($number - 1) % 24], $names[($number + 7) % 24]],
        };

        return [$locations[$origin], $locations[$destination]];
    }

    private function events(int $shipmentId, int $number, string $status, int $operator, array $origin, array $destination, array $locations, CarbonImmutable $anchor): void
    {
        $types = match ($status) {
            'CREATED' => [],
            'BOOKED' => ['CREATED', 'BOOKED', 'DOCUMENTS_RECEIVED', 'BOOKING_CONFIRMED'],
            'PICKED_UP' => ['CREATED', 'BOOKED', 'DOCUMENTS_RECEIVED', 'PICKED_UP', 'WEIGHED', 'READY_FOR_DEPARTURE'],
            'IN_TRANSIT' => ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'CHECKPOINT', 'WEATHER_UPDATE', 'CHECKPOINT', 'ETA_UPDATED', 'CHECKPOINT', 'ARRIVAL_APPROACH'],
            'DELIVERED' => ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'CHECKPOINT', 'CUSTOMS_REVIEW', 'CUSTOMS_RELEASED', 'CHECKPOINT', 'DESTINATION_ARRIVAL', 'UNLOADED', 'OUT_FOR_DELIVERY', 'DELIVERED'],
        };
        $start = match ($status) {
            'BOOKED' => $anchor->subDays(4), 'PICKED_UP' => $anchor->subDays(6),
            'IN_TRANSIT' => $anchor->subDays(11), default => $anchor->subDays(13),
        };
        foreach ($types as $index => $type) {
            $location = $index < 4 ? $origin : $destination;
            if ($number === 1 && $index >= 4 && $index < 8) {
                $location = $locations[$index < 6 ? 'Singapore' : 'Dubai'];
            }
            $time = $start->addDays($index);
            $id = DB::table('tracking_events')->insertGetId([
                'shipment_id' => $shipmentId, 'created_by' => $operator, 'event_type' => $type,
                'occurred_at' => $time, 'location_id' => $location['id'],
                'latitude' => $location['latitude'], 'longitude' => $location['longitude'],
                'description' => 'Synthetic demo: '.strtolower(str_replace('_', ' ', $type)).' at '.$location['name'].'.',
                'is_exception' => false, 'created_at' => $time, 'updated_at' => $time,
            ]);
            $this->audit($operator, 'seed.tracking_event.created', TrackingEvent::class, $id, ['shipment_id' => $shipmentId, 'event_type' => $type], $time);
        }
    }

    private function exception(int $shipmentId, int $number, string $shipmentStatus, int $operator, int $customer, CarbonImmutable $anchor): void
    {
        $numbers = [1, 3, 4, 20, 21, 22, 23, 24, 28, 25, 26, 27];
        $index = array_search($number, $numbers, true);
        if ($index === false) {
            return;
        }
        $types = ['PORT_CONGESTION', 'CUSTOMS_HOLD', 'DOCUMENTATION_ISSUE', 'WEATHER_DELAY', 'DAMAGED', 'MISROUTED'];
        $status = $number === 4 || $shipmentStatus === 'DELIVERED' ? 'RESOLVED' : ($index % 2 === 0 ? 'OPEN' : 'INVESTIGATING');
        $time = $anchor->subDays($shipmentStatus === 'DELIVERED' ? 5 : 3);
        $type = $types[$index % count($types)];
        $id = DB::table('shipment_exceptions')->insertGetId([
            'shipment_id' => $shipmentId, 'created_by' => $operator, 'resolved_by' => $status === 'RESOLVED' ? $operator : null,
            'type' => $type, 'severity' => $number === 3 ? 'HIGH' : 'MEDIUM', 'status' => $status,
            'description' => 'Synthetic demo: '.strtolower(str_replace('_', ' ', $type)).' requires operational attention.',
            'detected_at' => $time, 'resolved_at' => $status === 'RESOLVED' ? $time->addDay() : null,
            'created_at' => $time, 'updated_at' => $status === 'RESOLVED' ? $time->addDay() : $time,
        ]);
        $this->audit($operator, 'seed.shipment_exception.created', ShipmentException::class, $id, ['shipment_id' => $shipmentId, 'type' => $type, 'status' => $status], $time);
        $this->notification($customer, $shipmentId, 'EXCEPTION_UPDATED', 'Shipment exception '.$status, 'A '.strtolower(str_replace('_', ' ', $type)).' exception is '.$status.'.', $time);
    }

    private function notification(int $customer, int $shipment, string $type, string $title, string $message, CarbonImmutable $time): void
    {
        DB::table('notifications')->insert([
            'user_id' => $customer, 'shipment_id' => $shipment, 'type' => $type, 'title' => $title,
            'message' => $message, 'read_at' => null, 'created_at' => $time, 'updated_at' => $time,
        ]);
    }

    private function audit(int $actor, string $action, string $type, int $id, array $after, CarbonImmutable $time): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor, 'action' => $action, 'auditable_type' => $type,
            'auditable_id' => $id, 'before_data' => null, 'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => null, 'created_at' => $time,
        ]);
    }
}

