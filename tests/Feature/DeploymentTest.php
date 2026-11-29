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

    public function test_first_administrator_can_be_created_by_a_one_off_cloud_command(): void
    {
        putenv('CARGOTRACE_INITIAL_ADMIN_PASSWORD=private cloud password');

        try {
            $this->artisan('cargotrace:create-admin --email=cloud-owner@example.test --name="Cloud Owner" --password-env=CARGOTRACE_INITIAL_ADMIN_PASSWORD')
                ->doesntExpectOutputToContain('private cloud password')
                ->assertSuccessful();
        } finally {
            putenv('CARGOTRACE_INITIAL_ADMIN_PASSWORD');
        }

        $administrator = User::where('email', 'cloud-owner@example.test')->firstOrFail();
        $this->assertSame(UserRole::ADMINISTRATOR, $administrator->role);
        $this->assertTrue(Hash::check('private cloud password', $administrator->password));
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

    public function test_preflight_reports_blank_mysql_settings_without_exposing_credentials(): void
    {
        $originalConnection = config('database.default');
        try {
            config(['database.default' => 'mysql', 'database.connections.mysql.host' => '',
                'database.connections.mysql.port' => '', 'database.connections.mysql.database' => '',
                'database.connections.mysql.username' => '']);

            $this->artisan('cargotrace:check-deploy --connection-only')
                ->expectsOutput('FAIL MySQL host configured')
                ->expectsOutput('FAIL MySQL port configured')
                ->expectsOutput('FAIL MySQL database configured')
                ->expectsOutput('FAIL MySQL username configured')
                ->expectsOutput('FAIL Database connection')
                ->assertFailed();
        } finally {
            config(['database.default' => $originalConnection]);
        }
    }

    public function test_first_release_can_check_schema_before_an_administrator_exists(): void
    {
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://example.laravel.cloud',
            'app.key' => 'base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=',
            'session.driver' => 'database', 'session.secure' => true, 'session.http_only' => true,
            'cache.default' => 'database', 'queue.default' => 'sync']);

        $this->artisan('cargotrace:check-deploy --database --skip-admin')
            ->expectsOutput('PASS Database connection')
            ->expectsOutput('PASS Database table users')
            ->doesntExpectOutputToContain('Active administrator exists')
            ->assertSuccessful();
    }
}
