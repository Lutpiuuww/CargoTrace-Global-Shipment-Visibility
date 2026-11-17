<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return ['name' => 'Global Customer', 'email' => 'new@example.test',
            'password' => 'CargoTrace2026!', 'password_confirmation' => 'CargoTrace2026!'];
    }

    public function test_registration_creates_a_customer_with_hashed_password_and_audit(): void
    {
        $this->postJson('/api/register', $this->payload())->assertCreated()
            ->assertJsonPath('data.role', 'CUSTOMER')->assertJsonMissingPath('data.password');
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('CargoTrace2026!', $user->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.registered', 'actor_id' => $user->id]);
    }

    public function test_registration_rejects_privilege_escalation_and_invalid_input(): void
    {
        $this->postJson('/api/register', $this->payload() + ['role' => 'ADMINISTRATOR', 'is_active' => false])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'is_active']);
        $this->postJson('/api/register', array_replace($this->payload(), ['password_confirmation' => 'wrong']))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email_and_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'new@example.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/register', $this->payload())->assertUnprocessable();
        }
        $this->postJson('/api/register', $this->payload())->assertStatus(429);
        $this->assertDatabaseCount('users', 1);
    }
}
