<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DemoTransportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperationsMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_transport_seed_is_idempotent_and_exposes_three_modes(): void
    {
        User::factory()->create(['role' => UserRole::ADMINISTRATOR]);
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $this->seed(DemoTransportSeeder::class);
        $this->seed(DemoTransportSeeder::class);

        $this->assertDatabaseCount('shipments', 36);
        foreach (['AIR', 'SEA', 'LAND'] as $mode) {
            $this->assertSame(12, Shipment::query()->where('transport_mode', $mode)->where('is_demo', true)->count());
        }
        Sanctum::actingAs($customer);
        $this->getJson('/api/workspace/operations')->assertOk()
            ->assertJsonCount(36, 'data.shipments')
            ->assertJsonPath('data.shipments.0.is_demo', true);
    }

    public function test_operations_map_returns_only_owned_shipments_and_labels_fallback(): void
    {
        $customer = User::factory()->create();
        $own = Shipment::factory()->create(['customer_id' => $customer->id]);
        Shipment::factory()->create();
        Sanctum::actingAs($customer);
        $this->getJson('/api/workspace/operations')->assertOk()
            ->assertJsonCount(1, 'data.shipments')
            ->assertJsonPath('data.shipments.0.id', $own->id)
            ->assertJsonPath('data.shipments.0.position_source', 'origin_fallback');
    }

    public function test_facility_query_is_bounded_normalized_and_protects_upstream_data(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $this->getJson('/api/map/facilities?type=ports&south=-10&west=100&north=10&east=120')
            ->assertUnprocessable();
        Http::preventStrayRequests();
        Http::fake(['overpass-api.de/*' => Http::response(['elements' => [
            ['type' => 'node', 'id' => 123, 'lat' => -6.1, 'lon' => 106.8, 'tags' => ['name' => 'Port Example', 'secret' => 'private']],
            ['type' => 'way', 'id' => 456, 'center' => ['lat' => -6.2, 'lon' => 106.9], 'tags' => ['name' => 'Warehouse Example']],
        ]], 200)]);
        $this->getJson('/api/map/facilities?type=ports&south=-7&west=106&north=-6&east=107')
            ->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonFragment(['name' => 'Port Example'])
            ->assertJsonMissingPath('data.1.secret');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'overpass-api.de/api/interpreter'));
    }

    public function test_facility_overview_has_worldwide_reference_points_without_overpass(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::preventStrayRequests();

        foreach (['ports', 'airports', 'land'] as $type) {
            $this->getJson('/api/map/facilities?type='.$type.'&scope=overview')
                ->assertOk()
                ->assertJsonCount($type === 'land' ? 8 : ($type === 'ports' ? 12 : 11), 'data');
        }

        Http::assertNothingSent();
    }

    public function test_facility_upstream_failure_keeps_reference_points_available(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::preventStrayRequests();
        Http::fake(['overpass-api.de/*' => Http::response('provider secret', 500)]);
        $response = $this->getJson('/api/map/facilities?type=airports&south=1&west=103&north=2&east=104')
            ->assertOk()->assertJsonPath('data.0.name', 'Singapore Changi Airport');
        $this->assertStringNotContainsString('secret', $response->getContent());
    }
}

