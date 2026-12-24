<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        config()->set('app.name', 'Nama Aplikasi Uji');

        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Daftar | Nama Aplikasi Uji');
        $response->assertDontSee('SI-KEUANGAN');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => '  Test User  ',
            'email' => '  TEST@EXAMPLE.COM ',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
