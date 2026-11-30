<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DemoTransportSeeder;
use Database\Seeders\InternationalShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InternationalShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_worldwide_examples_are_additive_visible_and_animated_from_their_schedules(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMINISTRATOR]);
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $this->seed(InternationalShowcaseSeeder::class);
        $this->seed(InternationalShowcaseSeeder::class);

        $this->assertSame(9, Shipment::where('shipment_number', 'like', 'CT-GLOBAL-%')->count());
        $examples = Shipment::with(['origin', 'destination'])->where('shipment_number', 'like', 'CT-GLOBAL-%')->get();
        $directions = $examples->map(fn ($shipment) => [$shipment->origin->country_code, $shipment->destination->country_code]);
        $this->assertContains(['NL', 'ID'], $directions->all());
        $this->assertContains(['ID', 'SG'], $directions->all());
        $this->assertContains(['GB', 'US'], $directions->all());
        $this->assertContains(['MY', 'SG'], $directions->all());
        foreach ($examples as $shipment) {
            $this->assertTrue($shipment->is_demo);
            $this->assertGreaterThan(2, count($shipment->mapRoute()));
            $this->assertSame($customer->id, $shipment->customer_id);
        }

        Sanctum::actingAs($customer);
        $response = $this->getJson('/api/workspace/operations')->assertOk()->assertJsonCount(9, 'data.shipments');
        foreach ($response->json('data.shipments') as $shipment) {
            $this->assertGreaterThan(0, $shipment['illustrative_progress']);
            $this->assertLessThanOrEqual(.95, $shipment['illustrative_progress']);
            $this->assertSame('tracking_event', $shipment['position_source']);
        }

        $this->seed(DemoTransportSeeder::class);
        $this->seed(DemoTransportSeeder::class);
        $this->assertSame(9, Shipment::where('shipment_number', 'like', 'CT-GLOBAL-%')->count());

        Sanctum::actingAs($admin);
        $this->getJson('/api/workspace/operations')->assertOk()->assertJsonCount(45, 'data.shipments');
    }
}
