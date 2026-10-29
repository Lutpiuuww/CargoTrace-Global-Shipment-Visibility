<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_roles_can_login_with_real_bearer_tokens_and_logout_revokes_only_current_token(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $other = $user->createToken('other device');
            $response = $this->postJson('/api/login', [
                'email' => $user->email, 'password' => 'password', 'token_name' => 'test device',
            ])->assertOk()->assertJsonPath('data.role', $role->value)
                ->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.remember_token');
            $token = $response->json('token');
            $this->assertNotEmpty($token);
            Auth::forgetGuards();
            $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $user->id);
            Auth::forgetGuards();
            $this->withToken($token)->postJson('/api/logout')->assertNoContent();
            Auth::forgetGuards();
            $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
            $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->accessToken->id]);
            $this->flushHeaders();
            Auth::forgetGuards();
        }
        $this->assertDatabaseCount('audit_logs', 6);
        $audit = json_encode(DB::table('audit_logs')->get());
        $this->assertStringNotContainsString('password', $audit);
        $this->assertStringNotContainsString($token, $audit);
    }

    public function test_invalid_missing_and_inactive_accounts_have_same_safe_login_error(): void
    {
        $user = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);
        foreach ([[$user->email, 'wrong'], ['missing@example.test', 'password'], [$inactive->email, 'password']] as [$email, $password]) {
            $this->postJson('/api/login', compact('email', 'password') + ['token_name' => 'test'])
                ->assertUnauthorized()->assertExactJson([
                    'message' => 'The provided credentials are invalid.', 'code' => 'INVALID_CREDENTIALS',
                ]);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_expired_token_is_rejected_and_inactive_user_can_still_revoke_token(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('expired', ['*'], now()->subMinute());
        $this->withToken($expired->plainTextToken)->getJson('/api/user')->assertUnauthorized();
        Auth::forgetGuards();
        $token = $user->createToken('current');
        $user->update(['is_active' => false]);
        $this->withToken($token->plainTextToken)->getJson('/api/user')->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
        Auth::forgetGuards();
        $this->withToken($token->plainTextToken)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
    }

    public function test_login_is_rate_limited_with_retry_header(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong', 'token_name' => 'test'])
                ->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'missing@example.test', 'password' => 'wrong'])
            ->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    public function test_stateless_login_requires_token_name_and_protected_endpoints_require_authentication(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('token_name');
        foreach (['/api/user', '/api/shipments', '/api/carriers', '/api/locations', '/api/exceptions'] as $url) {
            $this->getJson($url)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
        }
    }

    public function test_first_party_session_login_and_logout(): void
    {
        $user = User::factory()->create();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost')->postJson('/api/login', [
            'email' => $user->email, 'password' => 'password',
        ])->assertOk()->assertJsonMissingPath('token');
        $this->assertAuthenticatedAs($user, 'web');
        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_stateful_login_rejects_missing_csrf_token_when_middleware_is_active(): void
    {
        config(['sanctum.stateful' => ['localhost']]);
        $this->app->instance('env', 'local');
        $this->withHeader('Origin', 'http://localhost')->postJson('/api/login', [
            'email' => 'customer@example.test', 'password' => 'password',
        ])->assertStatus(419)->assertJsonPath('code', 'CSRF_TOKEN_MISMATCH');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

