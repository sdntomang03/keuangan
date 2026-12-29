<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized()
            ->assertJson(['message' => 'Email atau password salah']);
    }

    public function test_api_login_is_throttled_after_three_failed_attempts(): void
    {
        $user = User::factory()->create();
        $key = strtolower($user->email).'|127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after'])
            ->assertJson(fn ($json) => $json->where('retry_after', fn ($seconds) => $seconds > 0 && $seconds <= 300)->etc());
    }
}
