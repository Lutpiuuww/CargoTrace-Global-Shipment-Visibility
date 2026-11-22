<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Laravel\Sanctum\Sanctum;
use Illuminate\Http\Request;

class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_administrator_is_created_without_default_credentials(): void
    {
        $this->artisan('cargotrace:create-admin')
            ->expectsQuestion('Administrator email', 'owner@example.test')
            ->expectsQuestion('Administrator name', 'Deployment Owner')
            ->expectsQuestion('Password (at least 12 characters)', 'test owner passphrase')
            ->expectsQuestion('Confirm password', 'test owner passphrase')
            ->assertSuccessful();
        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame(UserRole::ADMINISTRATOR, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('test owner passphrase', $user->password));
    }

    public function test_existing_customer_is_never_promoted_or_reset_by_setup_command(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test', 'role' => UserRole::CUSTOMER]);
        $password = $user->password;
        $this->artisan('cargotrace:create-admin')
            ->expectsQuestion('Administrator email', $user->email)
            ->expectsQuestion('Administrator name', 'Deployment Owner')
            ->expectsQuestion('Password (at least 12 characters)', 'test owner passphrase')
            ->expectsQuestion('Confirm password', 'test owner passphrase')
            ->expectsOutput('That email already exists. No account was changed.')
            ->assertFailed();
        $this->assertSame(UserRole::CUSTOMER, $user->fresh()->role);
        $this->assertSame($password, $user->fresh()->password);
    }

    public function test_readiness_check_reports_failures_without_secret_values(): void
    {
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://example.wasmer.app',
            'app.key' => 'invalid-secret-value', 'session.driver' => 'database', 'session.secure' => true,
            'session.http_only' => true, 'cache.default' => 'database', 'queue.default' => 'sync',
            'services.groq.key' => 'private-provider-value']);
        $this->artisan('cargotrace:check-deploy --database')
            ->expectsOutput('FAIL Application key configured')
            ->doesntExpectOutputToContain('invalid-secret-value')
            ->doesntExpectOutputToContain('private-provider-value')
            ->assertFailed();
    }

    public function test_only_the_current_request_host_is_stateful_for_new_edge_domains(): void
    {
        config(['sanctum.stateful' => [Sanctum::$currentRequestHostPlaceholder]]);
        $sameOrigin = Request::create('https://release-123.wasmer.app/api/user');
        $sameOrigin->headers->set('Referer', 'https://release-123.wasmer.app/app');
        $foreignOrigin = Request::create('https://release-123.wasmer.app/api/user');
        $foreignOrigin->headers->set('Referer', 'https://another-tenant.wasmer.app/app');
        $this->assertTrue(EnsureFrontendRequestsAreStateful::fromFrontend($sameOrigin));
        $this->assertFalse(EnsureFrontendRequestsAreStateful::fromFrontend($foreignOrigin));
    }

    public function test_missing_optional_assistant_key_does_not_block_a_complete_core_deployment(): void
    {
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://example.wasmer.app',
            'app.key' => 'base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=',
            'session.driver' => 'database', 'session.secure' => true, 'session.http_only' => true,
            'cache.default' => 'database', 'queue.default' => 'sync', 'services.groq.key' => '']);
        User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        $this->artisan('cargotrace:check-deploy --database')
            ->expectsOutput('INFO Optional assistant is not configured; core deployment checks continue.')
            ->expectsOutput('PASS Database table shipment_orders')
            ->expectsOutput('PASS Active administrator exists')
            ->assertSuccessful();
    }

    public function test_readiness_rejects_database_without_an_active_administrator(): void
    {
        User::factory()->create(['role' => UserRole::ADMINISTRATOR, 'is_active' => false]);
        User::factory()->create(['role' => UserRole::CUSTOMER, 'is_active' => true]);
        $this->artisan('cargotrace:check-deploy --database')
            ->expectsOutput('FAIL Active administrator exists')->assertFailed();
    }
}
