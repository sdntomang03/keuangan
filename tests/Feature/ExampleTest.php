<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_privacy_policy_page_is_public_and_linked_from_welcome(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi');

        $this->get('/')
            ->assertOk()
            ->assertSee(route('privacy'), false);
    }

    public function test_documentation_page_is_public_and_linked_from_welcome(): void
    {
        $this->get(route('documentation'))
            ->assertOk()
            ->assertSee('Dokumentasi Fitur SI-KEUANGAN')
            ->assertSee('Input Belanja & Talangan')
            ->assertSee('Tutup Buku');

        $this->get('/')
            ->assertOk()
            ->assertSee('/dokumentasi', false);
    }
}
