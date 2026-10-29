<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingRiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_map_uses_latest_valid_position_and_customer_ownership(): void
    {
        $operator = User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]);
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id, 'created_at' => now()->subDay()]);
        $location = Location::factory()->create(['latitude' => 1.2345, 'longitude' => 104.2345]);
        Sanctum::actingAs($operator);
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subMinutes(2)->toISOString(),
            'location_id' => $location->id,
        ])->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'POSITION', 'occurred_at' => now()->subMinute()->toISOString(),
            'latitude' => 2.5, 'longitude' => 105.5,
        ])->assertCreated();
        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.event_type', 'CHECKPOINT')
            ->assertJsonPath('data.1.event_type', 'POSITION');
        $this->getJson("/api/shipments/{$shipment->id}/map")->assertOk()
            ->assertJsonCount(2, 'data.points')->assertJsonPath('data.latest_position.latitude', 2.5);
        Sanctum::actingAs($customer);
        $this->getJson("/api/shipments/{$shipment->id}/map")->assertOk();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/shipments/{$shipment->id}/map")->assertNotFound();
    }

    public function test_invalid_tracking_inputs_are_rejected_without_history_or_audit(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $shipment = Shipment::factory()->create();
        $inactive = Location::factory()->create(['is_active' => false]);
        foreach ([
            ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->addDay()->toISOString(), 'latitude' => 1, 'longitude' => 2],
            ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->subDay()->toISOString(), 'latitude' => 91, 'longitude' => 2],
            ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->subDay()->toISOString(), 'location_id' => $inactive->id],
            ['event_type' => 'CHECKPOINT', 'occurred_at' => now()->subDay()->toISOString(), 'latitude' => 1],
        ] as $payload) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", $payload)->assertUnprocessable();
        }
        $this->assertDatabaseCount('tracking_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_delay_threshold_changes_are_audited_and_change_severity(): void
    {
        $shipment = Shipment::factory()->create([
            'expected_arrival_at' => now()->addDays(2),
            'eta_at' => now()->addDays(2)->addHours(12),
        ]);
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $this->getJson("/api/shipments/{$shipment->id}")->assertJsonPath('data.delay.severity', 'MEDIUM');
        $this->putJson('/api/delay-settings', ['low_max_hours' => 15, 'medium_max_hours' => 30])->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::ADMINISTRATOR]));
        $this->putJson('/api/delay-settings', ['low_max_hours' => 15, 'medium_max_hours' => 30])
            ->assertOk()->assertJsonPath('data.low_max_hours', 15);
        $this->getJson("/api/shipments/{$shipment->id}")->assertJsonPath('data.delay.severity', 'LOW');
        $this->assertDatabaseHas('audit_logs', ['action' => 'delay_settings.updated']);
        $this->putJson('/api/delay-settings', ['low_max_hours' => 30, 'medium_max_hours' => 20])->assertUnprocessable();
    }

    public function test_exception_lifecycle_notifies_only_owner_and_resolution_sets_actor_and_time(): void
    {
        $operator = User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]);
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($operator);
        $created = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Customs inspection.',
        ])->assertCreated()->json('data.id');
        $this->patchJson("/api/exceptions/{$created}", ['status' => 'RESOLVED'])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_EXCEPTION_TRANSITION');
        $this->patchJson("/api/exceptions/{$created}", ['status' => 'INVESTIGATING'])->assertOk();
        $this->patchJson("/api/exceptions/{$created}", ['status' => 'RESOLVED'])->assertOk()
            ->assertJsonPath('data.status', 'RESOLVED');
        $this->assertDatabaseHas('shipment_exceptions', ['id' => $created, 'resolved_by' => $operator->id]);
        $this->assertDatabaseCount('notifications', 3);
        Sanctum::actingAs($customer);
        $response = $this->getJson('/api/notifications')->assertOk();
        $this->assertCount(3, $response->json('data'));
        $id = $response->json('data.0.id');
        $this->patchJson("/api/notifications/{$id}/read")->assertOk();
        $this->assertDatabaseHas('notifications', ['id' => $id, 'user_id' => $customer->id]);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/notifications')->assertJsonCount(0, 'data');
        $this->patchJson("/api/notifications/{$id}/read")->assertNotFound();
    }

    public function test_eta_delay_change_notifies_owner_and_tracking_record_cannot_be_edited(): void
    {
        $customer = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $this->patchJson("/api/shipments/{$shipment->id}", [
            'eta_at' => $shipment->expected_arrival_at->copy()->addHours(30)->toISOString(),
        ])->assertOk()->assertJsonPath('data.delay.severity', 'HIGH');
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'type' => 'ETA_DELAYED']);
        $this->assertDatabaseCount('notifications', 1);
        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'Updated cargo'])->assertOk();
        $this->assertDatabaseCount('notifications', 1);
        $event = \App\Models\TrackingEvent::factory()->create(['shipment_id' => $shipment->id]);
        try {
            $event->update(['description' => 'Overwritten']);
            $this->fail('Tracking history must be immutable.');
        } catch (\LogicException $exception) {
            $this->assertSame('Tracking events are immutable.', $exception->getMessage());
        }
        $this->assertNotSame('Overwritten', $event->fresh()->description);
    }
}

