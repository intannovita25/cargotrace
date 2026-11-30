<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_customer_and_login_via_api(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'Global Trader',
            'email' => 'trader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'company' => 'Pacific Imports',
            'country' => 'Indonesia',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'trader@example.com',
            'password' => 'secret1234',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_invalid_login_returns_401(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_unauthenticated_access_to_protected_endpoints_returns_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
        $this->getJson('/api/dashboard/metrics')->assertStatus(401);
    }
}
