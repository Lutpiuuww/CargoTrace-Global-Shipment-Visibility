<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExternalWeatherApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_weather_adapter_normalizes_current_weather_and_scopes_customer(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $owner->id]);
        Http::preventStrayRequests();
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => [
            'time' => '2026-10-29T01:00', 'temperature_2m' => 28.5,
            'precipitation' => 0.2, 'wind_speed_10m' => 12.4, 'weather_code' => 3,
        ]], 200)]);
        Sanctum::actingAs($other);
        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertNotFound();
        Http::assertNothingSent();
        Sanctum::actingAs($owner);
        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk()
            ->assertJsonPath('data.weather.source', 'Open-Meteo')
            ->assertJsonPath('data.weather.temperature_c', 28.5);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.open-meteo.com/v1/forecast')
            && $request['timezone'] === 'UTC');
    }

    public function test_timeout_http_failure_and_empty_payload_return_safe_503(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $shipment = Shipment::factory()->create();
        foreach ([
            fn () => Http::fake(['api.open-meteo.com/*' => fn () => throw new ConnectionException('secret timeout')]),
            fn () => Http::fake(['api.open-meteo.com/*' => Http::response(['error' => 'secret upstream detail'], 500)]),
            fn () => Http::fake(['api.open-meteo.com/*' => Http::response(['current' => []], 200)]),
        ] as $configure) {
            Http::preventStrayRequests();
            $configure();
            $response = $this->getJson("/api/shipments/{$shipment->id}/weather")
                ->assertStatus(503)->assertJsonPath('code', 'EXTERNAL_API_UNAVAILABLE');
            $this->assertStringNotContainsString('secret', $response->getContent());
        }
    }

    public function test_api_error_contract_and_filter_allowlist(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));
        $this->postJson('/api/shipments', [])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        $this->getJson('/api/shipments/999999')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        $this->getJson('/api/shipments?sort=unsafe_sql')->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR');
    }
}

