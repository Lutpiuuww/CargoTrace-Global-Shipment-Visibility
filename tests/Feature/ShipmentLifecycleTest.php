<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_entire_lifecycle_records_history_and_audit_and_terminal_status_is_final(): void
    {
        $operator = User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]);
        Sanctum::actingAs($operator);
        $shipment = Shipment::factory()->create();
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
            $this->assertDatabaseHas('tracking_events', [
                'shipment_id' => $shipment->id, 'event_type' => $status, 'created_by' => $operator->id,
            ]);
        }
        $this->assertDatabaseCount('audit_logs', 4);
        foreach (ShipmentStatus::cases() as $status) {
            $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => $status->value])
                ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        }
        $this->assertDatabaseCount('tracking_events', 4);
        $this->assertDatabaseCount('audit_logs', 4);
        $this->assertSame(ShipmentStatus::DELIVERED, $shipment->fresh()->status);
    }

    public function test_illegal_and_backdated_transitions_do_not_change_records(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::ADMINISTRATOR]));
        $shipment = Shipment::factory()->create();
        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'IN_TRANSIT'])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        TrackingEvent::factory()->create(['shipment_id' => $shipment->id, 'occurred_at' => now()]);
        $this->postJson("/api/shipments/{$shipment->id}/status", [
            'status' => 'BOOKED', 'occurred_at' => now()->subDay()->toISOString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('occurred_at');
        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->status);
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_failure_rolls_back_status_and_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $shipment = Shipment::factory()->create();
        $this->mock(AuditLogService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])->assertStatus(500);
        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_customer_cannot_mutate_even_owned_shipment_and_cannot_read_other_history(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);
        $owned = Shipment::factory()->create(['customer_id' => $customer->id]);
        $other = Shipment::factory()->create();
        $exception = ShipmentException::factory()->create(['shipment_id' => $other->id]);
        foreach (['status', 'tracking', 'exceptions'] as $action) {
            $this->postJson("/api/shipments/{$owned->id}/{$action}", [])->assertForbidden();
        }
        foreach (['', '/tracking', '/exceptions'] as $suffix) {
            $this->getJson("/api/shipments/{$other->id}{$suffix}")->assertNotFound();
        }
        $this->getJson("/api/exceptions/{$exception->id}")->assertNotFound();
        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'RESOLVED'])->assertForbidden();
    }

    public function test_archived_shipments_hide_exceptions_without_erasing_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::ADMINISTRATOR]));
        $exception = ShipmentException::factory()->create();
        $exception->shipment->delete();
        $this->getJson("/api/exceptions/{$exception->id}")->assertNotFound();
        $this->patchJson("/api/exceptions/{$exception->id}", ['description' => 'Changed'])->assertNotFound();
        $this->getJson('/api/exceptions')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('shipment_exceptions', ['id' => $exception->id]);
    }
}

