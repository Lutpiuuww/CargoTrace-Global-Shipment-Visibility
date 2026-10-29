<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedScenarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('SEED_DEMO_PASSWORD=OnlyForAutomatedTests2026');
        $_ENV['SEED_DEMO_PASSWORD'] = 'OnlyForAutomatedTests2026';
        $_SERVER['SEED_DEMO_PASSWORD'] = 'OnlyForAutomatedTests2026';
    }

    protected function tearDown(): void
    {
        putenv('SEED_DEMO_PASSWORD');
        unset($_ENV['SEED_DEMO_PASSWORD'], $_SERVER['SEED_DEMO_PASSWORD']);
        parent::tearDown();
    }

    public function test_global_scenario_has_expected_counts_relationships_and_chronology(): void
    {
        $this->seed();
        foreach (['users' => 12, 'carriers' => 6, 'locations' => 24, 'shipments' => 30,
            'shipment_items' => 60, 'tracking_events' => 214, 'shipment_exceptions' => 12,
            'notifications' => 42, 'audit_logs' => 316] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame(1, User::where('role', UserRole::ADMINISTRATOR)->count());
        $this->assertSame(3, User::where('role', UserRole::LOGISTICS_OPERATOR)->count());
        $this->assertSame(8, User::where('role', UserRole::CUSTOMER)->count());
        foreach (['CREATED' => 5, 'BOOKED' => 5, 'PICKED_UP' => 5, 'IN_TRANSIT' => 8, 'DELIVERED' => 7] as $status => $count) {
            $this->assertSame($count, Shipment::where('status', $status)->count());
        }
        foreach (Shipment::with(['customer', 'carrier', 'origin', 'destination', 'trackingEvents'])->get() as $shipment) {
            $this->assertSame(UserRole::CUSTOMER, $shipment->customer->role);
            $this->assertNotSame($shipment->origin->id, $shipment->destination->id);
            $this->assertTrue($shipment->expected_arrival_at->gt($shipment->expected_departure_at));
            foreach ($shipment->trackingEvents as $event) {
                $this->assertTrue($event->occurred_at->lte(now()));
                $this->assertTrue($event->occurred_at->gte($shipment->created_at));
            }
        }
        $primary = Shipment::where('shipment_number', 'CT-2026-0001')->firstOrFail();
        $this->assertSame('customer@cargotrace.test', $primary->customer->email);
        $this->assertSame('Jakarta', $primary->origin->name);
        $this->assertSame('Rotterdam', $primary->destination->name);
        $this->assertEquals(12, $primary->expected_arrival_at->diffInHours($primary->eta_at));
        $this->assertSame(0, Shipment::where('shipment_number', 'CT-2026-0002')->firstOrFail()->exceptions()->count());
        foreach (Notification::all() as $notification) {
            $this->assertSame($notification->shipment->customer_id, $notification->user_id);
        }
    }

    public function test_rerun_preserves_existing_credentials_non_demo_data_and_modified_shipments(): void
    {
        $existing = User::factory()->create(['email' => 'customer@cargotrace.test', 'name' => 'Existing customer']);
        $password = $existing->password;
        $nonDemo = Shipment::factory()->create();
        $this->seed();
        $shipment = Shipment::where('shipment_number', 'CT-2026-0001')->firstOrFail();
        $shipment->update(['cargo_type' => 'User modified cargo']);
        $counts = [];
        foreach (['users', 'carriers', 'locations', 'shipments', 'shipment_items', 'tracking_events', 'shipment_exceptions', 'notifications', 'audit_logs'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $this->seed();
        foreach ($counts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame($password, $existing->fresh()->password);
        $this->assertSame('Existing customer', $existing->fresh()->name);
        $this->assertSame('User modified cargo', $shipment->fresh()->cargo_type);
        $this->assertNotNull($nonDemo->fresh());
    }

    public function test_conflicting_demo_role_rolls_back_instead_of_changing_permissions(): void
    {
        $existing = User::factory()->create(['email' => 'operator@cargotrace.test', 'role' => UserRole::CUSTOMER]);
        try {
            $this->seed();
            $this->fail('A conflicting role must reject the seed.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('different role', $exception->getMessage());
        }
        $this->assertSame(UserRole::CUSTOMER, $existing->fresh()->role);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_domain_factories_create_valid_related_models(): void
    {
        foreach ([Carrier::class, Location::class, Shipment::class, ShipmentItem::class,
            TrackingEvent::class, ShipmentException::class, Notification::class, AuditLog::class] as $model) {
            $record = $model::factory()->create();
            $this->assertTrue($record->exists);
            $this->assertNotNull($record->fresh());
        }
    }
}

