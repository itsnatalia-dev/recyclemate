<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_are_displayed_in_indonesian(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => '',
            'phone' => '',
            'password' => '',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'name' => 'Kolom nama wajib diisi.',
            'email' => 'Kolom email wajib diisi.',
            'phone' => 'Kolom nomor HP wajib diisi.',
            'password' => 'Kolom password wajib diisi.',
        ]);
    }

    public function test_authentication_messages_are_in_indonesian(): void
    {
        $this->assertSame(
            'Email atau password yang dimasukkan tidak cocok.',
            __('auth.failed'),
        );

        $this->assertSame(
            'Password yang dimasukkan salah.',
            __('auth.password'),
        );

        $this->assertSame(
            'Terlalu banyak percobaan masuk. Coba lagi dalam 30 detik.',
            __('auth.throttle', ['seconds' => 30]),
        );
    }

    public function test_password_reset_messages_are_in_indonesian(): void
    {
        $this->assertSame(
            'Kami tidak menemukan pengguna dengan alamat email tersebut.',
            __('passwords.user'),
        );
    }

    public function test_pagination_labels_are_in_indonesian(): void
    {
        $this->assertSame('« Sebelumnya', html_entity_decode(strip_tags(__('pagination.previous'))));
        $this->assertSame('Berikutnya »', html_entity_decode(strip_tags(__('pagination.next'))));
        $this->assertSame('Menampilkan', __('Showing'));
        $this->assertSame('Buka halaman 2', __('Go to page :page', ['page' => 2]));
    }

    public function test_error_pages_are_in_indonesian(): void
    {
        $this->assertSame('Halaman tidak ditemukan', __('Not Found'));
        $this->assertSame('Akses ditolak', __('Forbidden'));
    }
}
