<?php

namespace Database\Seeders;

use App\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoTransportSeeder extends Seeder
{
    public function run(): void
    {
        $customers = DB::table('users')->where('role', 'CUSTOMER')->where('is_active', true)->pluck('id')->all();
        $actor = DB::table('users')->whereIn('role', ['ADMINISTRATOR', 'LOGISTICS_OPERATOR'])->where('is_active', true)->value('id');
        if (empty($customers) || ! $actor) {
            throw new RuntimeException('Demo transport needs one active Customer and one active staff account.');
        }

        DB::transaction(function () use ($customers, $actor): void {
            $now = CarbonImmutable::now('UTC');

            // Replace only the legacy transport examples; keep other illustrative and user data.
            DB::table('shipments')->where('shipment_number', 'like', 'CT-DEMO-%')->delete();

            $places = [
                // Aceh & Sumatra Utara Infrastructure (Universitas Malikussaleh / Lhokseumawe & Medan hub)
                'LSW' => ['Bandara Malikussaleh (Unimal / Lhokseumawe)', 'Lhokseumawe', 'Indonesia', 'ID', 5.2275, 96.9500, 'Asia/Jakarta'],
                'BTJ' => ['Bandara Sultan Iskandar Muda', 'Banda Aceh', 'Indonesia', 'ID', 5.5244, 95.4194, 'Asia/Jakarta'],
                'KNO' => ['Bandara Internasional Kualanamu', 'Medan', 'Indonesia', 'ID', 3.6422, 98.8853, 'Asia/Jakarta'],
                'TXE' => ['Bandara Rembele (Dataran Tinggi Gayo)', 'Bener Meriah', 'Indonesia', 'ID', 4.7242, 96.8489, 'Asia/Jakarta'],
                'LHK' => ['Pelabuhan Krueng Geukueh (Lhokseumawe Port)', 'Lhokseumawe', 'Indonesia', 'ID', 5.2447, 97.0264, 'Asia/Jakarta'],
                'BLW' => ['Pelabuhan Belawan (BICT Container Terminal)', 'Medan', 'Indonesia', 'ID', 3.7844, 98.6922, 'Asia/Jakarta'],
                'KTJ' => ['Pelabuhan Kuala Tanjung Multipurpose', 'Batubara', 'Indonesia', 'ID', 3.3611, 99.4444, 'Asia/Jakarta'],
                'SBG' => ['Pelabuhan Bebas Sabang (CT3 Free Port)', 'Sabang', 'Indonesia', 'ID', 5.8925, 95.3189, 'Asia/Jakarta'],
                'UNM' => ['Hub Logistik Kampus Unimal Reuleuet & Cunda', 'Lhokseumawe', 'Indonesia', 'ID', 5.2289, 96.9944, 'Asia/Jakarta'],
                'CUN' => ['Depo Logistik Cunda Lhokseumawe', 'Lhokseumawe', 'Indonesia', 'ID', 5.1764, 97.1350, 'Asia/Jakarta'],
                'KIM' => ['Kawasan Industri Medan (KIM Mabar)', 'Medan', 'Indonesia', 'ID', 3.6706, 98.6758, 'Asia/Jakarta'],
                'LBA' => ['Pusat Kargo Terpadu Lueng Bata', 'Banda Aceh', 'Indonesia', 'ID', 5.5342, 95.3375, 'Asia/Jakarta'],
                'AMP' => ['Terminal Kargo Terpadu Amplas', 'Medan', 'Indonesia', 'ID', 3.5358, 98.7183, 'Asia/Jakarta'],
                'PMS' => ['Pusat Distribusi Pematang Siantar', 'Pematang Siantar', 'Indonesia', 'ID', 2.9589, 99.0683, 'Asia/Jakarta'],

                // Worldwide Global Gateways (Global 1-World Coverage)
                'CGK' => ['Bandara Internasional Soekarno-Hatta', 'Tangerang', 'Indonesia', 'ID', -6.1256, 106.6559, 'Asia/Jakarta'],
                'JKT' => ['Pelabuhan Tanjung Priok', 'Jakarta', 'Indonesia', 'ID', -6.1014, 106.8828, 'Asia/Jakarta'],
                'SBY' => ['Pelabuhan Tanjung Perak', 'Surabaya', 'Indonesia', 'ID', -7.1989, 112.7333, 'Asia/Jakarta'],
                'SIN' => ['Singapore Changi Airport', 'Singapore', 'Singapore', 'SG', 1.3644, 103.9915, 'Asia/Singapore'],
                'SGP' => ['Port of Singapore', 'Singapore', 'Singapore', 'SG', 1.2644, 103.8222, 'Asia/Singapore'],
                'RTM' => ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 'NL', 51.9475, 4.1333, 'Europe/Amsterdam'],
                'SHA' => ['Port of Shanghai (Yangshan)', 'Shanghai', 'China', 'CN', 30.6258, 122.0625, 'Asia/Shanghai'],
                'DXB' => ['Dubai International Airport', 'Dubai', 'United Arab Emirates', 'AE', 25.2532, 55.3657, 'Asia/Dubai'],
                'JEA' => ['Jebel Ali Port', 'Dubai', 'United Arab Emirates', 'AE', 25.0097, 55.0603, 'Asia/Dubai'],
                'FRA' => ['Frankfurt Airport', 'Frankfurt', 'Germany', 'DE', 50.0379, 8.5622, 'Europe/Berlin'],
                'HND' => ['Tokyo Haneda Airport', 'Tokyo', 'Japan', 'JP', 35.5494, 139.7798, 'Asia/Tokyo'],
                'LAX' => ['Los Angeles International Airport', 'Los Angeles', 'United States', 'US', 33.9416, -118.4085, 'America/Los_Angeles'],
                'SYD' => ['Sydney Kingsford Smith Airport', 'Sydney', 'Australia', 'AU', -33.9461, 151.1772, 'Australia/Sydney'],
            ];

            $locations = [];
            foreach ($places as $code => [$name, $city, $country, $countryCode, $lat, $lon, $timezone]) {
                $locations[$code] = DB::table('locations')->where('name', $name)->where('country_code', $countryCode)->value('id')
                    ?? DB::table('locations')->insertGetId([
                        'name' => $name, 'city' => $city, 'country' => $country,
                        'country_code' => $countryCode, 'latitude' => $lat, 'longitude' => $lon,
                        'timezone' => $timezone, 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
            }

            $carriers = [];
            foreach (['AIR' => ['CargoTrace Global Air Express', 'DEMA'], 'SEA' => ['CargoTrace Global Ocean Line', 'DEMS'], 'LAND' => ['CargoTrace Trans-Sumatra Freight', 'DEML']] as $mode => [$name, $code]) {
                $carriers[$mode] = DB::table('carriers')->where('code', $code)->value('id')
                    ?? DB::table('carriers')->insertGetId([
                        'name' => $name, 'code' => $code, 'is_active' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
            }

            // Exactly 4 routes per mode × 3 shipments per route = 36 demo shipments total (12 Air, 12 Sea, 12 Land)
            $routes = [
                'AIR' => [
                    [
                        'LSW', 'SIN',
                        [[4.4, 97.9], [3.6422, 98.8853], [2.5, 101.4]],
                        'Biji Kopi Arabika Gayo & Komponen Presisi',
                        'Kopi Arabika Organik Takengon Grade 1',
                        'Boeing 737-800BCF PK-UNM (Unimal Sky Express)',
                        'PK-UNM',
                        25, 'Ton', 150000000, // Rp 3.75 Miliar per 25 ton
                        'Cerah Berawan di Selat Malaka', 29.5,
                        'Cuaca cerah kondusif di sepanjang koridor udara Aceh-Medan-Singapura. Kecepatan jelajah optimal 780 km/jam.',
                        780,
                    ],
                    [
                        'BTJ', 'FRA',
                        [[10.2, 85.5], [17.5, 68.2], [25.2532, 55.3657], [33.5, 43.1], [42.1, 28.5]],
                        'Tuna Loin Segar & Minyak Atsiri Nilam Aceh',
                        'Komoditas Ekspor Perikanan & Atsiri',
                        'Boeing 777-200F PK-ACE (Aceh Global Cargo)',
                        'PK-ACE',
                        18, 'Ton', 250000000, // Rp 4.5 Miliar
                        'Turbulensi Sedang di Teluk Benggala', -15.0,
                        'Turbulensi musim muson di perairan Teluk Benggala. Ketinggian jelajah disesuaikan demi keselamatan muatan.',
                        790,
                    ],
                    [
                        'KNO', 'HND',
                        [[1.3644, 103.9915], [9.8, 110.2], [21.5, 120.4], [31.2, 131.8]],
                        'Semikonduktor & Suku Cadang Elektronik',
                        'Komponen Mikroelektronika Presisi Tinggi',
                        'Airbus A330-300P2F JA-812C (Nippon Sumatra Cargo)',
                        'JA-812C',
                        35, 'Ton', 365000000, // Rp 12.8 Miliar
                        'Cerah di Laut Cina Selatan', 26.0,
                        'Kondisi atmosfer tenang dan stabil di atas koridor Pasifik Barat. Kecepatan jelajah 850 km/jam.',
                        850,
                    ],
                    [
                        'SIN', 'LAX',
                        [[-8.5, 115.2], [-20.5, 134.1], [-33.9461, 151.1772], [-15.2, 175.5], [10.5, -155.0]],
                        'Instrumen Medis Robotik & Avionik',
                        'Medical Diagnostic & Robotic Systems',
                        'Boeing 747-8F N748CT (Trans-Pacific Heavy)',
                        'N748CT',
                        22, 'Ton', 840000000, // Rp 18.5 Miliar
                        'Angin Buritan Kuat di Samudra Pasifik', -32.0,
                        'Tailwind di Samudra Pasifik mendukung penerbangan antar-benua.',
                        920,
                    ],
                ],
                'SEA' => [
                    [
                        'LHK', 'RTM',
                        [[5.8, 95.8], [6.2, 85.0], [11.5, 60.0], [12.8, 44.2], [30.4, 32.4], [35.2, 20.1], [36.1, -5.3], [48.5, -5.2]],
                        'Batu Bara Bituminus & Pupuk Urea Granul PIM',
                        'Batu Bara Kalori Tinggi & Pupuk Iskandar Muda',
                        'Bulk Carrier MV Krueng Geukueh Star IMO-9821430',
                        'IMO-9821430',
                        14500, 'Ton', 1500000, // Rp 21.75 Miliar per 14,500 ton batu bara
                        'Gelombang 2.8m di Selat Malaka', 27.0,
                        'Tinggi gelombang laut 2.8 meter di perairan barat Aceh. Kecepatan disesuaikan 11 knot demi keselamatan muatan curah.',
                        22,
                    ],
                    [
                        'BLW', 'SHA',
                        [[2.8, 101.2], [1.2644, 103.8222], [5.5, 105.8], [15.2, 112.5], [23.5, 118.2]],
                        'Minyak Kelapa Sawit (CPO) & Oleokimia',
                        'Crude Palm Oil (CPO) Grade Ekspor Belawan',
                        'Chemical Tanker MT Belawan Samudera IMO-9734120',
                        'IMO-9734120',
                        8200, 'Ton', 12000000, // Rp 98.4 Miliar
                        'Hujan Rintik Lokal di Pesisir Malaya', 28.0,
                        'Kondisi perairan stabil dengan ombak 1.2 meter. Kecepatan pelayaran konstan 14 knot.',
                        26,
                    ],
                    [
                        'KTJ', 'JEA',
                        [[4.5, 98.0], [6.0, 93.5], [7.2, 80.5], [14.5, 62.0], [24.0, 58.5]],
                        'Aluminium Ingot & Komponen Baja Industri',
                        'Aluminium Batangan & Struktur Konstruksi',
                        'Container Vessel MV Kuala Tanjung Express IMO-9562811',
                        'IMO-9562811',
                        5600, 'Ton', 7500000, // Rp 42 Miliar
                        'Laut Tenang di Laut Arab', 29.0,
                        'Kondisi pelayaran sangat baik di Laut Arab, kecepatan 16.5 knot stabil.',
                        30,
                    ],
                    [
                        'SBG', 'SYD',
                        [[3.2, 97.5], [-1.0, 101.0], [-5.8, 105.5], [-6.1014, 106.8828], [-8.2, 115.5], [-20.0, 128.0]],
                        'Komoditas Rempah Kering & Kopi Organik',
                        'Pala, Cengkeh & Biji Kopi Ekspor Sabang',
                        'Feeder Cargo KM Sabang Mandiri IMO-9410982',
                        'IMO-9410982',
                        4800, 'Ton', 3500000, // Rp 16.8 Miliar
                        'Angin Kencang 24 knot di Selat Sunda', 26.5,
                        'Arus laut kuat di perairan Selat Sunda menyebabkan sedikit perlambatan laju kapal.',
                        24,
                    ],
                ],
                'LAND' => [
                    [
                        'UNM', 'KIM',
                        [[5.1802, 97.1408], [5.0514, 97.3218], [4.7431, 97.7712], [4.4725, 97.9622], [4.2889, 98.0556], [3.7511, 98.4839]],
                        'Batu Bara Padat PLTU & Kopi Arabika Gayo',
                        'Pasokan Batu Bara Industri PLTU & Kopi Gayo',
                        'Truk Heavy-Duty Scania R580 BL-8812-AA',
                        'BL-8812-AA',
                        38, 'Ton', 17000000, // Rp 646 Juta
                        'Hujan Rintik di Jalinsum Aceh Tamiang', 27.0,
                        'Aspal basah di ruas Lintas Sumatera Aceh Tamiang. Pengemudi menjaga batas aman 55 km/jam.',
                        58,
                    ],
                    [
                        'CUN', 'LBA',
                        [[5.2014, 96.7025], [5.2236, 96.2558], [5.3811, 95.9611]],
                        'Semen Andalas & Produk Pangan Pabrik',
                        'Bahan Bangunan Konstruksi & Sembako',
                        'Truk Fuso Fighter FN62 BL-9041-ZZ',
                        'BL-9041-ZZ',
                        28, 'Ton', 13500000, // Rp 378 Juta
                        'Cerah Panas 32°C di Sigli - Pidie', 32.0,
                        'Cuaca cerah panas, jarak pandang jernih tanpa hambatan di jalan nasional Banda Aceh - Medan.',
                        65,
                    ],
                    [
                        'AMP', 'PMS',
                        [[3.5189, 98.8750], [3.3289, 99.1625]],
                        'Distribusi Ritel Supermarket & Consumer Goods',
                        'Fast Moving Consumer Goods (FMCG)',
                        'Truk Box Hino 500 Wingbox BK-8105-XQ',
                        'BK-8105-XQ',
                        24, 'Ton', 21500000, // Rp 516 Juta
                        'Hujan Lebat di Tebing Tinggi', 24.5,
                        'Hujan lebat disertai genangan air di ruas jalan Tebing Tinggi - Pematang Siantar.',
                        50,
                    ],
                    [
                        'KIM', 'BLW',
                        [[3.7125, 98.6811], [3.7500, 98.6889]],
                        'Kontainer Ekspor Karet Lembaran SIR-20 Siap Muat Kapal',
                        'Standard Indonesian Rubber (SIR-20)',
                        'Truk Gandeng Volvo FMX 440 Container Hauler BK-9932-CT',
                        'BK-9932-CT',
                        42, 'Ton', 32000000, // Rp 1.34 Miliar
                        'Berawan Sejuk di Koridor Tol Belmera', 28.0,
                        'Arus lalu lintas Tol Pelabuhan Belmera lancar, truk menuju dermaga kontainer.',
                        55,
                    ],
                ],
            ];

            // Specific Delay & Exception Scenarios across the 36 fleets
            // format: [$delayHours, $exceptionType, $severity, $exceptionDesc]
            $scenarios = [
                // AIR (12 shipments)
                0 => [0, null, null, null],
                1 => [0, null, null, null],
                2 => [0, null, null, null],
                3 => [28, 'WEATHER_DELAY', 'HIGH', 'Badai Siklon Muson di Teluk Benggala: Ketinggian jelajah dialihkan, keterlambatan 28 jam.'],
                4 => [0, null, null, null],
                5 => [14, 'CUSTOMS_HOLD', 'MEDIUM', 'Gagal Pengiriman Sementara: Pemeriksaan Dokumen Karantina Bea Cukai Kualanamu Tertahan.'],
                6 => [0, null, null, null],
                7 => [0, null, null, null],
                8 => [6, 'WEATHER_DELAY', 'LOW', 'Turbulensi di Laut Cina Selatan, delay 6 jam.'],
                9 => [0, null, null, null],
                10 => [0, null, null, null],
                11 => [0, null, null, null],

                // SEA (12 shipments)
                12 => [0, null, null, null],
                13 => [36, 'PORT_CONGESTION', 'HIGH', 'Tertahan Antrean Sandar: Dermaga Curah Kering Rotterdam Padat (+36 Jam).'],
                14 => [0, null, null, null],
                15 => [0, null, null, null],
                16 => [18, 'WEATHER_DELAY', 'MEDIUM', 'Ombak Tinggi 3.5m di Selat Malaka: Nakhoda memperlambat kapal ke 9 knot (+18 Jam).'],
                17 => [0, null, null, null],
                18 => [0, null, null, null],
                19 => [32, 'PORT_CONGESTION', 'HIGH', 'Antrean Dermaga Petikemas BICT Belawan Padat, Kapal Menunggu Alokasi Sandar.'],
                20 => [0, null, null, null],
                21 => [0, null, null, null],
                22 => [10, 'WEATHER_DELAY', 'MEDIUM', 'Arus Kuat di Selat Sunda memperlambat pelayaran (+10 Jam).'],
                23 => [0, null, null, null],

                // LAND (12 shipments)
                24 => [0, null, null, null],
                25 => [26, 'DAMAGED', 'HIGH', 'Gagal Pengiriman: Kemasan Muatan Rusak Saat Transit di Bireuen, Menunggu Unit Evakuasi.'],
                26 => [0, null, null, null],
                27 => [0, null, null, null],
                28 => [0, null, null, null],
                29 => [12, 'CUSTOMS_HOLD', 'MEDIUM', 'Tertahan Pemeriksaan Muatan di Pos Pabean Lintas Batas.'],
                30 => [0, null, null, null],
                31 => [16, 'MISROUTED', 'MEDIUM', 'Deviasi Jalur: Jalan Amblas di Tebing Tinggi, Truk Menunggu Rute Alternatif (+16 Jam).'],
                32 => [0, null, null, null],
                33 => [0, null, null, null],
                34 => [0, null, null, null],
                35 => [0, null, null, null],
            ];

            $globalCounter = 0;
            foreach ($routes as $mode => $routeList) {
                foreach ($routeList as $routeIndex => $def) {
                    [$origin, $destination, $via, $cargo, $commodity, $vehicleName, $vehicleId, $weightBase, $unit, $unitVal, $weatherCond, $temp, $weatherImp, $speed] = $def;

                    for ($copy = 1; $copy <= 3; $copy++) {
                        $idx = $globalCounter++;
                        $number = sprintf('CT-DEMO-%s-%02d', $mode, $routeIndex * 3 + $copy);

                        [$delayH, $excType, $excSeverity, $excDesc] = $scenarios[$idx] ?? [0, null, null, null];

                        $departure = $now->subHours(4 + $routeIndex * 3 + $copy);
                        $arrival = $now->addDays($mode === 'SEA' ? 14 : ($mode === 'AIR' ? 2 : 3));
                        $eta = $delayH > 0 ? $arrival->addHours($delayH) : $arrival;

                        $route = array_merge([
                            [(float) $places[$origin][4], (float) $places[$origin][5]],
                        ], $via, [[(float) $places[$destination][4], (float) $places[$destination][5]]]);

                        $weight = $weightBase + ($copy - 1) * ($mode === 'SEA' ? 500 : ($mode === 'AIR' ? 2 : 3));
                        $volume = ($weight * 1.8) / 100;
                        $totalValuation = $weight * $unitVal;

                        $assignedCustomer = count($customers) === 1 ? $customers[0] : (
                            in_array($idx, [0, 3, 9, 12, 16, 22, 24, 25], true) ? $customers[0] : $customers[(abs($idx - 1) % (count($customers) - 1)) + 1]
                        );

                        $shipmentId = DB::table('shipments')->insertGetId([
                            'shipment_number' => $number,
                            'customer_id' => $assignedCustomer,
                            'carrier_id' => $carriers[$mode],
                            'origin_location_id' => $locations[$origin],
                            'destination_location_id' => $locations[$destination],
                            'cargo_type' => $cargo,
                            'transport_mode' => $mode,
                            'is_demo' => true,
                            'demo_route_points' => json_encode($route, JSON_THROW_ON_ERROR),
                            'vehicle_name' => $vehicleName.' (Armada #'.$copy.')',
                            'vehicle_identifier' => $vehicleId.'-'.$copy,
                            'weather_condition' => $weatherCond,
                            'weather_temp_c' => $temp,
                            'weather_impact' => $weatherImp,
                            'speed_kmh' => $speed,
                            'weight' => $weight,
                            'volume' => $volume > 0 ? $volume : 12.0,
                            'expected_departure_at' => $departure,
                            'expected_arrival_at' => $arrival,
                            'eta_at' => $eta,
                            'status' => 'IN_TRANSIT',
                            'created_at' => $departure,
                            'updated_at' => $now,
                        ]);

                        DB::table('shipment_items')->insert([
                            'shipment_id' => $shipmentId,
                            'description' => $commodity.' (Muatan Utama)',
                            'quantity' => (int) $weight,
                            'unit' => $unit,
                            'declared_value' => $totalValuation,
                            'sku' => sprintf('SKU-%s-%02d-A', $mode, $routeIndex * 3 + $copy),
                            'created_at' => $departure,
                            'updated_at' => $departure,
                        ]);

                        DB::table('tracking_events')->insert([
                            'shipment_id' => $shipmentId,
                            'created_by' => $actor,
                            'event_type' => 'IN_TRANSIT',
                            'occurred_at' => $departure,
                            'location_id' => $locations[$origin],
                            'latitude' => $places[$origin][4],
                            'longitude' => $places[$origin][5],
                            'description' => 'Keberangkatan tercatat dari '.$places[$origin][0].' menuju '.$places[$destination][0].'. Muatan: '.$cargo.'. Nilai Kargo: Rp '.number_format($totalValuation, 0, ',', '.').'.',
                            'is_exception' => $delayH > 0 || $excType !== null,
                            'created_at' => $departure,
                            'updated_at' => $departure,
                        ]);

                        if ($excType !== null) {
                            DB::table('shipment_exceptions')->insert([
                                'shipment_id' => $shipmentId,
                                'created_by' => $actor,
                                'type' => $excType,
                                'severity' => $excSeverity ?? ($delayH > 24 ? 'HIGH' : ($delayH > 6 ? 'MEDIUM' : 'LOW')),
                                'status' => 'INVESTIGATING',
                                'description' => $excDesc ?? $weatherImp,
                                'detected_at' => $now->subHours(2),
                                'created_at' => $now->subHours(2),
                                'updated_at' => $now->subHours(2),
                            ]);
                        }

                        DB::table('audit_logs')->insert([
                            'actor_id' => $actor,
                            'action' => 'seed.demo_transport.created',
                            'auditable_type' => Shipment::class,
                            'auditable_id' => $shipmentId,
                            'after_data' => json_encode([
                                'shipment_number' => $number,
                                'transport_mode' => $mode,
                                'cargo' => $cargo,
                                'declared_value' => $totalValuation,
                                'is_demo' => true,
                            ], JSON_THROW_ON_ERROR),
                            'created_at' => $now,
                        ]);
                    }
                }
            }
        });
    }
}
