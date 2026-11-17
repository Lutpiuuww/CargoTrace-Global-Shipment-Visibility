<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_endpoints_require_authentication(): void
    {
        $carrier = $this->carrier();
        $location = $this->location();

        foreach (['carriers' => $carrier, 'locations' => $location] as $resource => $record) {
            $this->getJson("/api/{$resource}")->assertUnauthorized();
            $this->getJson("/api/{$resource}/{$record->id}")->assertUnauthorized();
            $this->postJson("/api/{$resource}", [])->assertUnauthorized();
            $this->patchJson("/api/{$resource}/{$record->id}", [])->assertUnauthorized();
            $this->deleteJson("/api/{$resource}/{$record->id}")->assertUnauthorized();
        }
    }

    public function test_operator_and_customer_can_read_but_cannot_mutate_master_data(): void
    {
        $carrier = $this->carrier();
        $location = $this->location();

        foreach ([UserRole::LOGISTICS_OPERATOR, UserRole::CUSTOMER] as $role) {
            Sanctum::actingAs($this->user($role));
            foreach (['carriers' => $carrier, 'locations' => $location] as $resource => $record) {
                $this->getJson("/api/{$resource}")->assertOk()->assertJsonCount(1, 'data');
                $this->getJson("/api/{$resource}/{$record->id}")->assertOk()->assertJsonPath('data.id', $record->id);
                $this->postJson("/api/{$resource}", [])->assertForbidden();
                $this->patchJson("/api/{$resource}/{$record->id}", ['name' => 'Forbidden'])->assertForbidden();
                $this->deleteJson("/api/{$resource}/{$record->id}")->assertForbidden();
            }
        }

        $this->assertSame('Test Carrier', $carrier->fresh()->name);
        $this->assertTrue($location->fresh()->is_active);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_inactive_administrator_cannot_read_or_write_master_data(): void
    {
        $carrier = $this->carrier();
        $location = $this->location();
        Sanctum::actingAs($this->user(UserRole::ADMINISTRATOR, false));

        foreach (['carriers' => $carrier, 'locations' => $location] as $resource => $record) {
            $this->getJson("/api/{$resource}")->assertForbidden();
            $this->getJson("/api/{$resource}/{$record->id}")->assertForbidden();
            $this->postJson("/api/{$resource}", [])->assertForbidden();
            $this->patchJson("/api/{$resource}/{$record->id}", ['name' => 'Forbidden'])->assertForbidden();
            $this->deleteJson("/api/{$resource}/{$record->id}")->assertForbidden();
        }
    }

    public function test_administrator_creates_updates_and_deactivates_carrier_with_audit(): void
    {
        $admin = $this->user(UserRole::ADMINISTRATOR);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/carriers', [
            'name' => 'Atlas Freight Network',
            'code' => ' atfx ',
            'actor_id' => 999999,
        ])->assertCreated()->assertJsonPath('data.code', 'ATFX')->assertJsonPath('data.is_active', true);
        $carrierId = $response->json('data.id');

        $this->patchJson("/api/carriers/{$carrierId}", [
            'name' => 'BlueHarbor Logistics',
            'code' => 'BHLX',
        ])->assertOk()->assertJsonPath('data.name', 'BlueHarbor Logistics');
        $this->deleteJson("/api/carriers/{$carrierId}")->assertNoContent();

        $this->assertDatabaseHas('carriers', ['id' => $carrierId, 'is_active' => false]);
        foreach (['carrier.created', 'carrier.updated', 'carrier.deactivated'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'actor_id' => $admin->id,
                'auditable_id' => $carrierId,
                'auditable_type' => Carrier::class,
                'action' => $action,
            ]);
        }
        $audit = AuditLog::query()->where('action', 'carrier.deactivated')->firstOrFail();
        $this->assertTrue($audit->before_data['is_active']);
        $this->assertFalse($audit->after_data['is_active']);
    }

    public function test_carrier_validation_rejects_duplicate_codes_and_invalid_fields_without_partial_writes(): void
    {
        $this->carrier(['code' => 'USED']);
        Sanctum::actingAs($this->user(UserRole::ADMINISTRATOR));

        $this->postJson('/api/carriers', ['name' => 'Duplicate', 'code' => 'used'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/carriers', ['name' => '', 'code' => 'invalid code', 'is_active' => 'maybe'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'code', 'is_active']);

        $this->assertDatabaseCount('carriers', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_administrator_can_create_update_and_reactivate_location(): void
    {
        Sanctum::actingAs($this->user(UserRole::ADMINISTRATOR));
        $response = $this->postJson('/api/locations', $this->locationPayload(['country_code' => 'id']))
            ->assertCreated()->assertJsonPath('data.country_code', 'ID')->assertJsonPath('data.is_active', true);
        $id = $response->json('data.id');

        $this->patchJson("/api/locations/{$id}", ['city' => 'Jakarta Utara'])
            ->assertOk()->assertJsonPath('data.city', 'Jakarta Utara');
        $this->deleteJson("/api/locations/{$id}")->assertNoContent();
        $this->patchJson("/api/locations/{$id}", ['is_active' => true])->assertOk()->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('audit_logs', ['action' => 'location.created', 'auditable_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.updated', 'auditable_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.deactivated', 'auditable_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.reactivated', 'auditable_id' => $id]);
    }

    public function test_location_validation_enforces_coordinates_timezone_and_real_country_code(): void
    {
        Sanctum::actingAs($this->user(UserRole::ADMINISTRATOR));
        $this->postJson('/api/locations', $this->locationPayload([
            'latitude' => 91, 'longitude' => -181, 'timezone' => 'Mars/Olympus', 'country_code' => 'ZZ',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude', 'timezone', 'country_code']);
        $this->assertDatabaseCount('locations', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_location_name_country_combination_is_unique_on_create_and_partial_update(): void
    {
        $first = $this->location(['name' => 'Central Warehouse', 'country_code' => 'ID']);
        $second = $this->location(['name' => 'Central Warehouse', 'country_code' => 'SG', 'country' => 'Singapore']);
        Sanctum::actingAs($this->user(UserRole::ADMINISTRATOR));

        $this->postJson('/api/locations', $this->locationPayload(['name' => $first->name]))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson("/api/locations/{$second->id}", ['country_code' => 'ID'])
            ->assertUnprocessable()->assertJsonValidationErrors('country_code');
        $this->patchJson("/api/locations/{$first->id}", ['name' => $first->name])
            ->assertOk();
        $this->assertSame('SG', $second->fresh()->country_code);
    }

    public function test_deactivation_preserves_shipment_and_tracking_relationships(): void
    {
        $admin = $this->user(UserRole::ADMINISTRATOR);
        $customer = $this->user(UserRole::CUSTOMER);
        $carrier = $this->carrier();
        $origin = $this->location();
        $destination = $this->location(['name' => 'Singapore Port', 'country_code' => 'SG', 'country' => 'Singapore']);
        $shipment = Shipment::query()->create([
            'shipment_number' => 'CT-MASTER-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'expected_departure_at' => now()->subDay(),
            'expected_arrival_at' => now()->addDay(),
            'status' => ShipmentStatus::CREATED,
        ]);
        $event = TrackingEvent::query()->create([
            'shipment_id' => $shipment->id, 'created_by' => $admin->id, 'event_type' => 'CREATED',
            'occurred_at' => now()->subDay(), 'location_id' => $origin->id,
        ]);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/carriers/{$carrier->id}")->assertNoContent();
        $this->deleteJson("/api/locations/{$origin->id}")->assertNoContent();
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'carrier_id' => $carrier->id, 'origin_location_id' => $origin->id]);
        $this->assertDatabaseHas('tracking_events', ['id' => $event->id, 'location_id' => $origin->id]);
        $this->assertNotNull($shipment->fresh()->carrier);
        $this->assertNotNull($event->fresh()->location);
    }

    public function test_lists_support_bounded_pagination_filters_and_allowlisted_sorting(): void
    {
        $this->carrier(['name' => 'Alpha', 'code' => 'ALPHA']);
        $this->carrier(['name' => 'Beta', 'code' => 'BETA', 'is_active' => false]);
        $this->carrier(['name' => 'Gamma', 'code' => 'GAMMA']);
        $this->location(['name' => 'Port One']);
        $this->location(['name' => 'Port Two', 'country_code' => 'SG', 'country' => 'Singapore']);
        Sanctum::actingAs($this->user(UserRole::CUSTOMER));

        $this->getJson('/api/carriers?is_active=1&sort=name&direction=desc&per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Gamma')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/carriers?search=BET')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'BETA');
        $this->getJson('/api/locations?country_code=sg&per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.country_code', 'SG');
        foreach (['carriers', 'locations'] as $resource) {
            $this->getJson("/api/{$resource}?per_page=101")->assertUnprocessable()->assertJsonValidationErrors('per_page');
            $this->getJson("/api/{$resource}?sort=not_a_column")->assertUnprocessable()->assertJsonValidationErrors('sort');
        }
    }

    public function test_master_data_write_rolls_back_when_audit_record_fails(): void
    {
        $admin = $this->user(UserRole::ADMINISTRATOR);
        $auditLog = $this->createMock(AuditLogService::class);
        $auditLog->expects($this->once())->method('record')->willThrowException(new RuntimeException('Audit unavailable'));
        $service = new MasterDataService($auditLog);

        try {
            $service->save(new Carrier, ['name' => 'Must roll back', 'code' => 'ROLLBACK'], $admin);
            $this->fail('The audit exception must propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }

        $this->assertDatabaseMissing('carriers', ['code' => 'ROLLBACK']);
    }

    private function user(UserRole $role, bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $active]);
    }

    private function carrier(array $attributes = []): Carrier
    {
        return Carrier::query()->create(array_merge(['name' => 'Test Carrier', 'code' => 'TEST', 'is_active' => true], $attributes));
    }

    private function locationPayload(array $attributes = []): array
    {
        return array_merge([
            'name' => 'Jakarta Port', 'city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID',
            'latitude' => -6.2088, 'longitude' => 106.8456, 'timezone' => 'Asia/Jakarta', 'is_active' => true,
        ], $attributes);
    }

    private function location(array $attributes = []): Location
    {
        return Location::query()->create($this->locationPayload($attributes));
    }
}
