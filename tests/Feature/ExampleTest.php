<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Pastikan halaman root menampilkan halaman login untuk pengguna tamu.
     */
    public function test_the_application_renders_login_page_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Masuk ke Akun Anda');
    }
}
