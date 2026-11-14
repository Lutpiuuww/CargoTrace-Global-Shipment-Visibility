<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_and_active_user_sees_workspace(): void
    {
        $this->get('/')->assertRedirect('/app');
        $this->get('/app')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Selamat datang kembali.');
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/app');
        $this->get('/app')->assertOk()->assertSee('CargoTrace')->assertSee('Peta global');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/app')->assertRedirect('/login');
    }

    public function test_inactive_account_cannot_open_workspace(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/app')->assertForbidden();
    }

    public function test_workspace_summary_is_real_and_customer_scoped(): void
    {
        $customer = User::factory()->create();
        $own = Shipment::factory()->create(['customer_id' => $customer->id, 'status' => 'IN_TRANSIT']);
        Shipment::factory()->create(['status' => 'DELIVERED']);
        Sanctum::actingAs($customer);
        $this->getJson('/api/workspace/summary')->assertOk()
            ->assertJsonPath('data.shipments', 1)->assertJsonPath('data.in_transit', 1)
            ->assertJsonPath('data.delivered', 0);
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::ADMINISTRATOR]));
        $this->getJson('/api/workspace/summary')->assertJsonPath('data.shipments', 2);
    }

    public function test_operator_cannot_manage_accounts_or_read_audit(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::LOGISTICS_OPERATOR]));
        $this->getJson('/api/workspace/users')->assertForbidden();
        $this->getJson('/api/workspace/audits')->assertForbidden();
        $this->postJson('/api/workspace/users', [])->assertForbidden();
    }

    public function test_web_session_can_read_same_origin_api_for_live_frontend(): void
    {
        config(['sanctum.stateful' => ['localhost']]);
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/app');
        $this->withHeader('Referer', 'http://localhost/app')->getJson('/api/user')
            ->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withHeader('Referer', 'http://localhost/app')->getJson('/api/workspace/summary')
            ->assertOk()->assertJsonPath('data.shipments', 0);
    }

    public function test_admin_can_create_user_without_exposing_password_and_cannot_remove_own_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMINISTRATOR]);
        Sanctum::actingAs($admin);
        $response = $this->postJson('/api/workspace/users', [
            'name' => 'New Customer', 'email' => 'new-customer@example.test',
            'password' => 'LongSecretPassword2026', 'role' => 'CUSTOMER', 'is_active' => true,
        ])->assertCreated()->assertJsonMissingPath('data.password');
        $this->assertNotSame('LongSecretPassword2026', User::findOrFail($response->json('data.id'))->password);
        $this->assertStringNotContainsString('LongSecretPassword2026', \App\Models\AuditLog::firstOrFail()->toJson());
        $this->patchJson('/api/workspace/users/'.$admin->id, ['is_active' => false])->assertUnprocessable();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_customer_cannot_read_accounts_or_audit_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));
        $this->getJson('/api/workspace/users')->assertForbidden();
        $this->getJson('/api/workspace/audits')->assertForbidden();
    }
}

