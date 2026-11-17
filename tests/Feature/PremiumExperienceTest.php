<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PremiumExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function delivery(User $owner, string $at, string $scheduled): Shipment
    {
        $shipment = Shipment::factory()->create(['customer_id'=>$owner->id, 'status'=>'DELIVERED','expected_arrival_at'=>$scheduled]);
        TrackingEvent::factory()->create(['shipment_id'=>$shipment->id,'event_type'=>'DELIVERED','occurred_at'=>$at]);
        return $shipment;
    }

    public function test_insights_use_recorded_deliveries_and_customer_ownership(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-14 12:00:00', 'UTC'));
        $owner=User::factory()->create(['role'=>UserRole::CUSTOMER]);
        $other=User::factory()->create(['role'=>UserRole::CUSTOMER]);
        $this->delivery($owner,'2026-11-13 10:00:00','2026-11-13 12:00:00');
        $this->delivery($owner,'2026-11-12 15:00:00','2026-11-12 12:00:00');
        $this->delivery($owner,'2026-10-01 15:00:00','2026-10-01 12:00:00');
        $this->delivery($other,'2026-11-13 10:00:00','2026-11-13 12:00:00');
        Shipment::factory()->create(['customer_id'=>$owner->id,'status'=>'DELIVERED']);
        Sanctum::actingAs($owner);
        $this->getJson('/api/workspace/insights?days=30')->assertOk()
            ->assertJsonPath('data.current.delivered',2)->assertJsonPath('data.current.on_time',1)
            ->assertJsonPath('data.current.rate',50)->assertJsonPath('data.previous.delivered',1)
            ->assertJsonPath('data.delta_points',50)->assertJsonCount(30,'data.daily')->assertJsonCount(2,'data.records');
        $this->getJson('/api/workspace/insights?days=999')->assertUnprocessable();
    }

    public function test_empty_insights_do_not_invent_a_rate_or_comparison(): void
    {
        Sanctum::actingAs(User::factory()->create(['role'=>UserRole::CUSTOMER]));
        $this->getJson('/api/workspace/insights?days=7')->assertOk()->assertJsonPath('data.current.rate',null)
            ->assertJsonPath('data.delta_points',null)->assertJsonCount(7,'data.daily');
    }

    public function test_pdf_is_downloadable_for_owner_and_staff_but_not_other_customers(): void
    {
        $owner=User::factory()->create(['role'=>UserRole::CUSTOMER]);
        $shipment=Shipment::factory()->create(['customer_id'=>$owner->id]);
        $url='/shipments/'.$shipment->id.'/report.pdf';
        $this->get($url)->assertRedirect('/login');
        $response=$this->actingAs($owner)->get($url)->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->actingAs(User::factory()->create(['role'=>UserRole::CUSTOMER]))->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role'=>UserRole::LOGISTICS_OPERATOR]))->get($url)->assertOk();
    }
}
