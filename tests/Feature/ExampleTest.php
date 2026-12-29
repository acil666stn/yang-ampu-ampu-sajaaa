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

    public function test_language_switch_updates_homepage_and_navigation_language(): void
    {
        $this->from('/')
            ->post(route('language.switch', 'id'))
            ->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Informasi penting')
            ->assertSee('Jam layanan')
            ->assertSee('Kembali ke atas');
    }
}
