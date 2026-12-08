<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\BookingRate;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ShipmentOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $staff;
    private BookingRate $rate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->create(['role' => UserRole::CUSTOMER, 'is_active' => true]);
        $this->staff = User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR, 'is_active' => true]);
        $this->rate = BookingRate::create(['origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create(['city' => 'Singapore', 'country_code' => 'SG', 'latitude' => 1.35, 'longitude' => 103.82])->id,
            'transport_mode' => 'AIR', 'service' => 'Standard test', 'base_idr' => 50000,
            'per_kg_idr' => 10000, 'volumetric_divisor' => 5000, 'packing_idr' => 25000, 'is_active' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['booking_rate_id' => $this->rate->id, 'sender_name' => 'Sender', 'sender_phone' => '+62123456',
            'pickup_address' => 'Jakarta collection address', 'recipient_name' => 'Recipient', 'recipient_phone' => '+65123456',
            'delivery_address' => 'Singapore delivery address', 'cargo' => 'Coffee beans', 'weight_kg' => '2.25',
            'length_cm' => 50, 'width_cm' => 40, 'height_cm' => 30, 'packing' => 1], $overrides);
    }

    private function order(): ShipmentOrder
    {
        $this->actingAs($this->customer)->post('/orders/quote', $this->payload())->assertRedirect();
        $token = session('booking_quote.token');
        $this->post('/orders', ['quote_token' => $token])->assertRedirect();
        return ShipmentOrder::where('quote_token', $token)->firstOrFail();
    }

    private function payment(string $outcome = 'PAID'): array
    {
        return ['idempotency_key' => (string) Str::uuid(), 'method' => 'VIRTUAL_ACCOUNT', 'outcome' => $outcome];
    }

    public function test_customer_can_quote_import_export_and_domestic_routes_without_a_prelisted_tariff(): void
    {
        $jakarta = Location::factory()->create(['name' => 'Jakarta city logistics hub', 'city' => 'Jakarta',
            'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.2088, 'longitude' => 106.8456]);
        $tokyo = Location::factory()->create(['name' => 'Tokyo city logistics hub', 'city' => 'Tokyo',
            'country' => 'Japan', 'country_code' => 'JP', 'latitude' => 35.68, 'longitude' => 139.69]);
        $surabaya = Location::factory()->create(['name' => 'Surabaya city logistics hub', 'city' => 'Surabaya',
            'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -7.26, 'longitude' => 112.75]);

        $this->actingAs($this->customer);
        foreach ([[$jakarta, $tokyo, 'EXPORT'], [$tokyo, $jakarta, 'IMPORT'],
            [$jakarta, $surabaya, 'DOMESTIC']] as [$origin, $destination, $direction]) {
            $payload = $this->payload(['booking_rate_id' => null, 'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id, 'transport_mode' => 'AIR']);
            $this->post('/orders/quote', $payload)->assertRedirect();
            $this->assertSame($direction, session('booking_quote.quote.direction'));
            $this->assertGreaterThan(0, session('booking_quote.quote.total_idr'));
        }
        $this->post('/orders/quote', $this->payload(['booking_rate_id' => null,
            'origin_location_id' => $tokyo->id, 'destination_location_id' => $jakarta->id,
            'transport_mode' => 'LAND']))->assertSessionHasErrors('transport_mode');
        $this->post('/orders/quote', $this->payload(['booking_rate_id' => null,
            'origin_location_id' => $jakarta->id, 'destination_location_id' => $tokyo->id,
            'transport_mode' => 'SEA']))->assertSessionHasErrors('transport_mode');
    }

    public function test_checkout_methods_are_recorded_and_filterable_by_administrators(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        foreach (['QRIS', 'CRYPTO', 'CARD', 'VIRTUAL_ACCOUNT'] as $method) {
            $order = $this->order();
            $this->get('/orders/'.$order->id)->assertOk()->assertSee('Confirm payment')->assertDontSee('Simulated result');
            $this->post('/orders/'.$order->id.'/pay', ['method' => $method, 'idempotency_key' => (string) Str::uuid()])->assertRedirect();
            $this->assertDatabaseHas('simulated_payments', ['shipment_order_id' => $order->id, 'method' => $method, 'status' => 'PAID']);
            $this->actingAs($admin)->get('/orders?method='.$method)->assertOk()->assertSee($order->number)->assertSee('195,000');
        }
        $this->get('/orders?method=QRIS')->assertDontSee($order->number);
    }

    public function test_quote_uses_volumetric_weight_and_ignores_client_price_and_identity(): void
    {
        $this->actingAs($this->customer)->post('/orders/quote', $this->payload(['total_idr' => 1,
            'customer_id' => $this->staff->id, 'payment_status' => 'PAID']))->assertRedirect();
        $this->get('/orders/new?quote='.session('booking_quote.token'))->assertOk()->assertSee('195,000');
        $this->assertSame(12, session('booking_quote.quote.billable_kg'));
        $this->post('/orders', ['quote_token' => session('booking_quote.token'), 'total_idr' => 1])->assertRedirect();
        $order = ShipmentOrder::firstOrFail();
        $this->assertSame(195000, $order->total_idr);
        $this->assertSame($this->customer->id, $order->customer_id);
        $this->assertSame('PENDING', $order->payment_status);
        $this->assertNull($order->shipment_id);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_actual_weight_is_rounded_up_and_packing_is_optional(): void
    {
        $data = $this->payload(['weight_kg' => '15.25', 'packing' => 0]);
        $this->actingAs($this->customer)->post('/orders/quote', $data)->assertRedirect();
        $this->assertSame(16, session('booking_quote.quote.billable_kg'));
        $this->assertSame(210000, session('booking_quote.quote.total_idr'));
    }

    public function test_quote_survives_json_session_serialization_and_can_be_refreshed(): void
    {
        $this->actingAs($this->customer)->post('/orders/quote', $this->payload())->assertRedirect();
        $saved = json_decode(json_encode(session('booking_quote')), true);
        $this->withSession(['booking_quote' => $saved]);
        $this->get('/orders/new?quote='.$saved['token'])->assertOk()->assertSee('195,000');
        $this->get('/orders/new?quote='.$saved['token'])->assertOk()->assertSee('Create order &amp; continue', false);
        $this->post('/orders', ['quote_token' => $saved['token']])->assertRedirect();
        $this->assertDatabaseHas('shipment_orders', ['total_idr' => 195000, 'payment_status' => 'PENDING']);
    }

    public function test_invalid_dimensions_and_inactive_route_are_rejected(): void
    {
        $this->actingAs($this->customer)->post('/orders/quote', $this->payload(['length_cm' => 0, 'weight_kg' => -1]))
            ->assertSessionHasErrors(['length_cm', 'weight_kg']);
        $this->rate->update(['is_active' => false]);
        $this->post('/orders/quote', $this->payload())->assertSessionHasErrors('booking_rate_id');
        $this->rate->update(['is_active' => true]);
        $this->rate->origin->update(['is_active' => false]);
        $this->post('/orders/quote', $this->payload())->assertSessionHasErrors('booking_rate_id');
        $this->assertDatabaseCount('shipment_orders', 0);
    }

    public function test_quote_expiry_tariff_changes_and_duplicate_submissions(): void
    {
        $this->actingAs($this->customer)->post('/orders/quote', $this->payload())->assertRedirect();
        $token = session('booking_quote.token');
        $this->rate->update(['per_kg_idr' => 11000]);
        $this->post('/orders', ['quote_token' => $token])->assertSessionHasErrors('quote');
        $this->assertDatabaseCount('shipment_orders', 0);
        $this->post('/orders/quote', $this->payload())->assertRedirect();
        $token = session('booking_quote.token');
        $this->travel(31)->minutes();
        $this->post('/orders', ['quote_token' => $token])->assertSessionHasErrors('quote');
        $this->travelBack();
        $order = $this->order();
        $this->post('/orders', ['quote_token' => $order->quote_token])->assertRedirect('/orders/'.$order->id);
        $this->assertDatabaseCount('shipment_orders', 1);
    }

    public function test_successful_payment_is_idempotent_and_never_dispatches_goods(): void
    {
        $order = $this->order();
        $data = $this->payment();
        $this->post('/orders/'.$order->id.'/pay', $data + ['amount_idr' => 1])->assertRedirect();
        $this->post('/orders/'.$order->id.'/pay', $data)->assertRedirect();
        $this->post('/orders/'.$order->id.'/pay', $this->payment('FAILED'))->assertRedirect();
        $this->assertDatabaseCount('simulated_payments', 1);
        $this->assertDatabaseHas('simulated_payments', ['amount_idr' => 195000, 'status' => 'PAID']);
        $this->assertSame('PAID', $order->fresh()->payment_status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertDatabaseCount('shipments', 0);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Awaiting staff scheduling');
        $this->get('/orders/'.$order->id.'/invoice.pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_failed_and_simulated_expired_attempts_can_be_retried(): void
    {
        $order = $this->order();
        foreach (['FAILED', 'EXPIRED', 'PAID'] as $outcome) {
            $this->post('/orders/'.$order->id.'/pay', $this->payment($outcome))->assertRedirect();
            $this->assertSame($outcome, $order->fresh()->payment_status);
        }
        $this->assertDatabaseCount('simulated_payments', 3);
    }

    public function test_real_payment_deadline_blocks_success_and_unpaid_invoice(): void
    {
        $order = $this->order();
        $this->get('/orders/'.$order->id.'/invoice.pdf')->assertConflict();
        $this->travel(25)->hours();
        $this->post('/orders/'.$order->id.'/pay', $this->payment())->assertRedirect();
        $this->assertSame('EXPIRED', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
        $this->get('/orders/'.$order->id)->assertOk()->assertDontSee('Confirm payment')->assertSee('window has expired');
        $this->travelBack();
    }

    public function test_customers_cannot_read_pay_schedule_or_download_another_customers_order(): void
    {
        $order = $this->order();
        $other = User::factory()->create(['role' => UserRole::CUSTOMER, 'is_active' => true]);
        $this->actingAs($other)->get('/orders')->assertOk()->assertDontSee($order->number);
        $this->get('/orders/'.$order->id)->assertNotFound();
        $this->post('/orders/'.$order->id.'/pay', $this->payment())->assertNotFound();
        $this->get('/orders/'.$order->id.'/invoice.pdf')->assertNotFound();
        $this->post('/orders/'.$order->id.'/fulfill')->assertForbidden();
        $this->assertDatabaseCount('simulated_payments', 0);
    }

    public function test_staff_can_schedule_once_after_payment_and_customer_receives_tracking_notification(): void
    {
        $order = $this->order();
        $carrier = Carrier::factory()->create(['is_active' => true]);
        $schedule = ['carrier_id' => $carrier->id, 'expected_departure_at' => now()->addDay()->format('Y-m-d'),
            'expected_arrival_at' => now()->addDays(3)->format('Y-m-d')];
        $this->actingAs($this->staff)->post('/orders/'.$order->id.'/fulfill', $schedule)->assertSessionHasErrors('order');
        $this->actingAs($this->customer)->post('/orders/'.$order->id.'/pay', $this->payment())->assertRedirect();
        $this->actingAs($this->staff)->get('/orders/'.$order->id)->assertOk()->assertSee('Schedule shipment');
        $this->actingAs($this->customer)->getJson('/api/workspace/summary')->assertOk()
            ->assertJsonPath('data.bookings.awaiting_schedule', 1)->assertJsonPath('data.shipments', 0);
        $this->actingAs($this->staff)->post('/orders/'.$order->id.'/fulfill', $schedule)->assertRedirect();
        $this->post('/orders/'.$order->id.'/fulfill', $schedule)->assertRedirect();
        $this->assertDatabaseCount('shipments', 1);
        $shipmentId = $order->fresh()->shipment_id;
        $this->assertNotNull($shipmentId);
        $staffRoute = $this->getJson('/api/workspace/operations')->assertOk()->json('data.shipments.0.planned_route_points');
        $this->assertGreaterThan(2, count($staffRoute));
        $geometry = ['type' => 'LineString', 'coordinates' => [[106.8, -6.1], [105.2, -2.5], [103.8, 1.3]]];
        $this->actingAs($this->staff)->putJson('/api/shipments/'.$shipmentId.'/carrier-route', $geometry)->assertOk();
        $staffRoute = [[-6.1, 106.8], [-2.5, 105.2], [1.3, 103.8]];
        $this->actingAs($this->customer)->putJson('/api/shipments/'.$shipmentId.'/carrier-route', $geometry)->assertForbidden();
        $this->getJson('/api/shipments/'.$shipmentId.'/map')->assertOk()->assertJsonPath('data.planned_route_points', $staffRoute);
        $this->actingAs($this->customer)->getJson('/api/workspace/operations')->assertOk()->assertJsonPath('data.shipments.0.planned_route_points', $staffRoute);
        $this->getJson('/api/workspace/summary')->assertOk()->assertJsonPath('data.bookings.awaiting_schedule', 0)->assertJsonPath('data.shipments', 1);
        $this->assertDatabaseHas('shipments', ['id' => $shipmentId, 'customer_id' => $this->customer->id, 'status' => 'CREATED']);
        $this->assertSame($schedule['expected_departure_at'], $order->fresh()->shipment->expected_departure_at->utc()->toDateString());
        $this->assertSame($schedule['expected_arrival_at'], $order->fresh()->shipment->expected_arrival_at->utc()->toDateString());
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipmentId, 'event_type' => 'CREATED']);
        $this->assertDatabaseHas('notifications', ['shipment_id' => $shipmentId, 'user_id' => $this->customer->id]);
    }

    public function test_role_boundaries_and_inactive_users(): void
    {
        $order = $this->order();
        $this->actingAs($this->staff)->get('/orders/new')->assertForbidden();
        $this->post('/orders/quote', $this->payload())->assertForbidden();
        $this->post('/orders')->assertForbidden();
        $this->post('/orders/'.$order->id.'/pay', $this->payment())->assertForbidden();
        $this->actingAs($this->customer)->get('/orders/tariffs')->assertForbidden();
        $this->customer->update(['is_active' => false]);
        $this->get('/orders')->assertForbidden();
    }

    public function test_archived_shipments_preserve_booking_and_invoice_without_broken_tracking_link(): void
    {
        $order = $this->order();
        $this->post('/orders/'.$order->id.'/pay', $this->payment())->assertRedirect();
        $this->actingAs($this->staff)->post('/orders/'.$order->id.'/fulfill', [
            'carrier_id' => Carrier::factory()->create(['is_active' => true])->id,
            'expected_departure_at' => now()->addDay()->format('Y-m-d'),
            'expected_arrival_at' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect();
        $shipment = $order->fresh()->shipment;
        $administrator = User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        app(\App\Services\ShipmentService::class)->archive($shipment, $administrator);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Shipment archived');
        $this->actingAs($this->customer)->get('/orders/'.$order->id)->assertOk()
            ->assertSee('Shipment archived')->assertSee($shipment->shipment_number)
            ->assertDontSee('href="'.url('/app?view=shipments&shipment='.$shipment->id).'"', false);
        $this->get('/orders')->assertOk()->assertSee('Shipment archived');
        $this->get('/orders/'.$order->id.'/invoice.pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('PAID', $order->fresh()->payment_status);
        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseCount('shipments', 1);
    }

    public function test_tariffs_are_admin_only_and_sample_command_preserves_changes(): void
    {
        $this->artisan('cargotrace:seed-booking-rates')->assertSuccessful();
        $sample = BookingRate::where('service', 'Standard test tariff')->firstOrFail();
        $sample->update(['per_kg_idr' => 123, 'is_active' => false]);
        $this->artisan('cargotrace:seed-booking-rates')->assertSuccessful();
        $this->assertDatabaseCount('booking_rates', 11);
        $this->assertSame(123, $sample->fresh()->per_kg_idr);
        $this->assertFalse($sample->fresh()->is_active);
        $this->actingAs($this->staff)->get('/orders/tariffs')->assertOk();
        $this->post('/orders/tariffs/'.$this->rate->id.'/toggle')->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        $this->actingAs($admin)->post('/orders/tariffs/'.$this->rate->id.'/toggle')->assertRedirect();
        $this->assertFalse($this->rate->fresh()->is_active);
        $tariff = $this->rate->only(['origin_location_id', 'destination_location_id', 'transport_mode', 'service', 'base_idr', 'per_kg_idr', 'packing_idr', 'volumetric_divisor']);
        $this->post('/orders/tariffs', array_replace($tariff, ['per_kg_idr' => -1]))->assertSessionHasErrors('per_kg_idr');
        $this->post('/orders/tariffs', $tariff)->assertRedirect('/orders/tariffs');
        $this->assertDatabaseCount('booking_rates', 12);
    }

    public function test_page_rendering_guest_redirect_and_escaped_cargo(): void
    {
        $this->get('/orders')->assertRedirect('/login');
        $this->actingAs($this->customer)->get('/orders/new')->assertOk()->assertSee('Calculate shipping');
        $this->post('/orders/quote', $this->payload(['cargo' => '<script>alert(1)</script>']))->assertRedirect();
        $this->get('/orders/new?quote='.session('booking_quote.token'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->post('/orders', ['quote_token' => session('booking_quote.token')])->assertRedirect();
        $order = ShipmentOrder::firstOrFail();
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $this->get('/orders')->assertOk()->assertSee($order->number);
    }
}
