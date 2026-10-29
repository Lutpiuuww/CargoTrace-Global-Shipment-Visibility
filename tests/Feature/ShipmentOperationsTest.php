<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class ShipmentOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $administrator;
    private User $customer;
    private Carrier $carrier;
    private Location $origin;
    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR, 'is_active' => true]);
        $this->administrator = User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        $this->customer = User::factory()->create(['role' => UserRole::CUSTOMER, 'is_active' => true]);
        $this->carrier = Carrier::query()->create(['name' => 'Test Carrier', 'code' => 'TEST', 'is_active' => true]);
        $this->origin = Location::query()->create([
            'name' => 'Jakarta Port', 'city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID',
            'latitude' => -6.2, 'longitude' => 106.8, 'timezone' => 'Asia/Jakarta', 'is_active' => true,
        ]);
        $this->destination = Location::query()->create([
            'name' => 'Singapore Port', 'city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'SG',
            'latitude' => 1.3, 'longitude' => 103.8, 'timezone' => 'Asia/Singapore', 'is_active' => true,
        ]);
    }

    public function test_operator_creates_shipment_items_initial_history_and_audit(): void
    {
        Sanctum::actingAs($this->operator);
        $response = $this->postJson('/api/shipments', $this->payload())->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')->assertJsonCount(2, 'data.items');
        $id = $response->json('data.id');
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $id, 'event_type' => 'CREATED', 'created_by' => $this->operator->id,
            'location_id' => $this->origin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created', 'actor_id' => $this->operator->id, 'auditable_id' => $id]);
    }

    public function test_invalid_fields_and_inactive_relationships_leave_no_partial_data(): void
    {
        Sanctum::actingAs($this->operator);
        $this->carrier->update(['is_active' => false]);
        $data = $this->payload();
        $data['customer_id'] = $this->operator->id;
        $data['items'][0]['quantity'] = 0;
        $data['weight'] = -1;
        $this->postJson('/api/shipments', $data)->assertUnprocessable()
            ->assertJsonValidationErrors(['carrier_id', 'customer_id', 'items.0.quantity', 'weight']);
        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseCount('shipment_items', 0);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_dates_and_distinct_endpoints_are_validated_in_partial_updates(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->shipment();
        $this->patchJson('/api/shipments/'.$shipment->id, ['expected_arrival_at' => '2029-12-01T00:00:00Z'])
            ->assertUnprocessable()->assertJsonValidationErrors(['expected_arrival_at']);
        $this->patchJson('/api/shipments/'.$shipment->id, ['destination_location_id' => $this->origin->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['destination_location_id']);
        $this->patchJson('/api/shipments/'.$shipment->id, ['expected_departure_at' => '2030-02-01T00:00:00Z'])
            ->assertUnprocessable()->assertJsonValidationErrors(['expected_arrival_at', 'eta_at']);
        $this->assertSame('2030-01-01', $shipment->fresh()->expected_departure_at->toDateString());
    }

    public function test_duplicate_number_and_forged_status_or_actor_are_rejected(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->shipment();
        $this->postJson('/api/shipments', $this->payload())->assertUnprocessable()->assertJsonValidationErrors(['shipment_number']);
        $this->patchJson('/api/shipments/'.$shipment->id, ['status' => 'DELIVERED', 'actor_id' => $this->administrator->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'actor_id']);
        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->status);
        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_update_keeps_existing_item_ids_and_audits_replaced_items(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->shipment();
        $item = $shipment->items()->create(['description' => 'Old cargo', 'quantity' => 1]);
        $removed = $shipment->items()->create(['description' => 'Remove this', 'quantity' => 2]);
        $response = $this->patchJson('/api/shipments/'.$shipment->id, [
            'cargo_type' => 'Updated cargo',
            'items' => [
                ['id' => $item->id, 'description' => 'Updated cargo', 'quantity' => 3],
                ['description' => 'New cargo', 'quantity' => 5, 'declared_value' => '1250.50'],
            ],
        ])->assertOk()->assertJsonPath('data.cargo_type', 'Updated cargo')->assertJsonCount(2, 'data.items');
        $this->assertSame($item->id, $response->json('data.items.0.id'));
        $this->assertDatabaseMissing('shipment_items', ['id' => $removed->id]);
        $audit = AuditLog::query()->where('action', 'shipment.updated')->firstOrFail();
        $this->assertCount(2, $audit->before_data['items']);
        $this->assertSame('Updated cargo', $audit->after_data['cargo_type']);
        $this->assertSame($this->operator->id, $audit->actor_id);
    }

    public function test_foreign_item_id_cannot_be_moved_or_change_shipment_fields(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->shipment();
        $other = $this->shipment(['shipment_number' => 'CT-OTHER']);
        $item = $other->items()->create(['description' => 'Protected cargo', 'quantity' => 1]);
        $this->patchJson('/api/shipments/'.$shipment->id, [
            'cargo_type' => 'Invalid change',
            'items' => [['id' => $item->id, 'description' => 'Hijacked', 'quantity' => 10]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.id']);
        $this->assertSame('Electronics', $shipment->fresh()->cargo_type);
        $this->assertSame($other->id, $item->fresh()->shipment_id);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_customers_are_read_only_and_cannot_access_other_shipments_or_lists(): void
    {
        $own = $this->shipment();
        $otherCustomer = User::factory()->create(['role' => UserRole::CUSTOMER, 'is_active' => true]);
        $other = $this->shipment(['shipment_number' => 'CT-PRIVATE', 'customer_id' => $otherCustomer->id]);
        Sanctum::actingAs($this->customer);
        $this->getJson('/api/shipments')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/shipments?shipment_number=PRIVATE')->assertOk()->assertJsonCount(0, 'data');
        foreach (['', '/tracking', '/exceptions'] as $suffix) {
            $this->getJson('/api/shipments/'.$other->id.$suffix)->assertNotFound();
        }
        $this->postJson('/api/shipments', $this->payload(['shipment_number' => 'CT-NEW']))->assertForbidden();
        $this->patchJson('/api/shipments/'.$own->id, ['customer_id' => $otherCustomer->id])->assertForbidden();
        $this->deleteJson('/api/shipments/'.$own->id)->assertForbidden();
        $this->assertSame($this->customer->id, $own->fresh()->customer_id);
    }

    public function test_only_administrator_archives_and_history_remains_intact(): void
    {
        Sanctum::actingAs($this->operator);
        $id = $this->postJson('/api/shipments', $this->payload())->assertCreated()->json('data.id');
        $this->deleteJson('/api/shipments/'.$id)->assertForbidden();
        Sanctum::actingAs($this->administrator);
        $this->deleteJson('/api/shipments/'.$id)->assertNoContent();
        $this->assertSoftDeleted('shipments', ['id' => $id]);
        $this->assertDatabaseCount('shipment_items', 2);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $id, 'event_type' => 'CREATED']);
        $this->assertDatabaseHas('audit_logs', ['auditable_id' => $id, 'action' => 'shipment.archived']);
        $this->getJson('/api/shipments/'.$id)->assertNotFound();
        $this->getJson('/api/shipments')->assertJsonCount(0, 'data');
        $this->postJson('/api/shipments', $this->payload())->assertUnprocessable()->assertJsonValidationErrors(['shipment_number']);
    }

    public function test_filters_sorting_pagination_and_independent_to_date_are_validated(): void
    {
        Sanctum::actingAs($this->operator);
        $this->shipment(['shipment_number' => 'CT-A', 'eta_at' => '2030-01-11T00:00:00Z']);
        $this->shipment(['shipment_number' => 'CT-B', 'status' => ShipmentStatus::IN_TRANSIT]);
        $this->shipment(['shipment_number' => 'CT-C']);
        $this->getJson('/api/shipments?sort=shipment_number&direction=asc&per_page=1&page=2')
            ->assertOk()->assertJsonPath('data.0.shipment_number', 'CT-B')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/shipments?status=IN_TRANSIT&carrier_id='.$this->carrier->id)
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?is_delayed=1')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?to_date=2030-02-01')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/shipments?sort=customer_id&per_page=101')->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'per_page']);
    }

    public function test_lifecycle_records_each_transition_and_rejects_terminal_changes_atomically(): void
    {
        Sanctum::actingAs($this->operator);
        $id = $this->postJson('/api/shipments', $this->payload())->assertCreated()->json('data.id');
        $this->postJson('/api/shipments/'.$id.'/status', ['status' => 'DELIVERED'])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->postJson('/api/shipments/'.$id.'/status', ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
        }
        $this->postJson('/api/shipments/'.$id.'/status', ['status' => 'BOOKED'])
            ->assertUnprocessable()->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
        $this->assertDatabaseCount('tracking_events', 5);
        $this->assertDatabaseCount('audit_logs', 5);
        $this->assertDatabaseHas('shipments', ['id' => $id, 'status' => 'DELIVERED']);
    }

    public function test_failed_audit_rolls_back_shipment_items_and_history(): void
    {
        Sanctum::actingAs($this->operator);
        $this->mock(AuditLogService::class, function (MockInterface $mock) {
            $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->withoutExceptionHandling();
        try {
            $this->postJson('/api/shipments', $this->payload());
            $this->fail('Expected the simulated audit failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }
        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseCount('shipment_items', 0);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'shipment_number' => 'CT-TEST',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Electronics', 'weight' => '10.25', 'volume' => '1.50',
            'expected_departure_at' => '2030-01-01T00:00:00Z',
            'expected_arrival_at' => '2030-01-10T00:00:00Z',
            'eta_at' => '2030-01-10T00:00:00Z',
            'items' => [['description' => 'Components', 'quantity' => 2], ['description' => 'Equipment', 'quantity' => 1]],
        ], $overrides);
    }

    private function shipment(array $overrides = []): Shipment
    {
        $attributes = $this->payload($overrides);
        unset($attributes['items']);

        return Shipment::query()->create($attributes + ['status' => ShipmentStatus::CREATED]);
    }
}
