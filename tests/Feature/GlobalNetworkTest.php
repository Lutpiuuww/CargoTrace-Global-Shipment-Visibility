<?php

namespace Tests\Feature;

use App\Models\Location;
use Database\Seeders\GlobalNetworkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalNetworkTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_reference_hubs_are_valid_and_idempotent(): void
    {
        $this->seed(GlobalNetworkSeeder::class);
        $this->seed(GlobalNetworkSeeder::class);
        $this->assertDatabaseCount('locations', 77);
        foreach (Location::all() as $hub) {
            $this->assertContains($hub->timezone, timezone_identifiers_list());
            $this->assertTrue(abs((float)$hub->latitude) <= 90 && abs((float)$hub->longitude) <= 180);
        }
        $this->assertDatabaseCount('shipments', 0);
    }
}
