<?php

namespace App\Console\Commands;

use App\Models\BookingRate;
use App\Models\Location;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedBookingRates extends Command
{
    protected $signature = 'cargotrace:seed-booking-rates';
    protected $description = 'Add example worldwide booking tariffs without replacing existing rates or shipments';

    public function handle(): int
    {
        $count = DB::transaction(function () {
            $hubs = [
                'LHR' => ['Heathrow Airport', 'London', 'United Kingdom', 'GB', 51.47, -0.45, 'Europe/London'],
                'JFK' => ['John F. Kennedy International Airport', 'New York', 'United States', 'US', 40.64, -73.78, 'America/New_York'],
                'SIN' => ['Singapore Changi Airport', 'Singapore', 'Singapore', 'SG', 1.3644, 103.9915, 'Asia/Singapore'],
                'SYD' => ['Sydney Airport', 'Sydney', 'Australia', 'AU', -33.94, 151.18, 'Australia/Sydney'],
                'DXB' => ['Dubai International Airport', 'Dubai', 'United Arab Emirates', 'AE', 25.2532, 55.3657, 'Asia/Dubai'],
                'GRU' => ['São Paulo Guarulhos Airport', 'São Paulo', 'Brazil', 'BR', -23.43, -46.47, 'America/Sao_Paulo'],
                'LOS' => ['Port of Lagos', 'Lagos', 'Nigeria', 'NG', 6.44, 3.38, 'Africa/Lagos'],
                'HAM' => ['Port of Hamburg', 'Hamburg', 'Germany', 'DE', 53.53, 9.96, 'Europe/Berlin'],
                'RTM' => ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 'NL', 51.9475, 4.1333, 'Europe/Amsterdam'],
                'SGP' => ['Port of Singapore', 'Singapore', 'Singapore', 'SG', 1.2644, 103.8222, 'Asia/Singapore'],
                'SAN' => ['Port of Santos', 'Santos', 'Brazil', 'BR', -23.96, -46.30, 'America/Sao_Paulo'],
                'VAN' => ['Port of Vancouver', 'Vancouver', 'Canada', 'CA', 49.29, -123.11, 'America/Vancouver'],
                'JKT' => ['Jakarta example collection hub', 'Jakarta', 'Indonesia', 'ID', -6.2088, 106.8456, 'Asia/Jakarta'],
                'SBY' => ['Surabaya example collection hub', 'Surabaya', 'Indonesia', 'ID', -7.2575, 112.7521, 'Asia/Jakarta'],
            ];
            $locations = [];
            foreach ($hubs as $code => [$name, $city, $country, $countryCode, $latitude, $longitude, $timezone]) {
                $locations[$code] = Location::firstOrCreate(['name' => $name, 'country_code' => $countryCode],
                    ['city' => $city, 'country' => $country, 'latitude' => $latitude, 'longitude' => $longitude,
                        'timezone' => $timezone, 'is_active' => true]);
            }
            $created = 0;
            foreach ([['LHR', 'JFK', 'AIR', 250000, 120000], ['JFK', 'LHR', 'AIR', 250000, 120000],
                ['DXB', 'SIN', 'AIR', 180000, 85000], ['SIN', 'SYD', 'AIR', 200000, 95000],
                ['GRU', 'JFK', 'AIR', 250000, 130000], ['LOS', 'HAM', 'SEA', 350000, 18000],
                ['RTM', 'SGP', 'SEA', 400000, 22000], ['SAN', 'VAN', 'SEA', 450000, 26000],
                ['JKT', 'SBY', 'LAND', 50000, 8000], ['SBY', 'JKT', 'LAND', 50000, 8000]] as [$from, $to, $mode, $base, $perKg]) {
                $rate = BookingRate::firstOrCreate(['origin_location_id' => $locations[$from]->id,
                    'destination_location_id' => $locations[$to]->id, 'transport_mode' => $mode, 'service' => 'Standard test tariff'],
                    ['base_idr' => $base, 'per_kg_idr' => $perKg, 'volumetric_divisor' => 5000, 'packing_idr' => 25000, 'is_active' => true]);
                $created += (int) $rate->wasRecentlyCreated;
            }
            return $created;
        });
        $this->info($count.' example tariffs added. Existing tariffs and shipments were not replaced. No real carrier prices or payments.');
        return self::SUCCESS;
    }
}
