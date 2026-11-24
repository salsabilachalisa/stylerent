<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;

class AccessTest extends StyleRentTestCase
{
    public function test_pendaftaran_membuat_akun_pelanggan_dan_langsung_login(): void
    {
        $this->post('/daftar', [
            'name' => 'Vio Contoh', 'email' => 'vio@example.test', 'phone' => '081298765432',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'vio@example.test', 'role' => 'customer']);
        $this->assertAuthenticated();
    }

    public function test_pendaftaran_menolak_email_ganda_dan_sandi_pendek(): void
    {
        $this->customer(['email' => 'ada@example.test']);
        $this->post('/daftar', [
            'name' => 'Orang Lain', 'email' => 'ada@example.test', 'phone' => '081298765432',
            'password' => 'pendek', 'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_salah_sandi_ditolak_dan_benar_diterima(): void
    {
        $u = $this->customer(['email' => 'login@example.test']);
        $this->post('/masuk', ['email' => 'login@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', ['email' => 'login@example.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
    }

    public function test_tamu_diarahkan_ke_login_untuk_halaman_terlindungi(): void
    {
        foreach (['/checkout', '/pesanan', '/wishlist', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
    }

    public function test_pelanggan_tidak_boleh_masuk_admin(): void
    {
        $this->actingAs($this->customer());
        foreach (['/admin', '/admin/pesanan', '/admin/produk', '/admin/laporan', '/admin/pengiriman', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_semua_halaman_publik_dan_admin_tampil_tanpa_error(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/katalog', '/keranjang', '/masuk', '/daftar'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/katalog?q=gaun&sort=price-low')->assertOk();

        $this->actingAs($this->admin());
        foreach ([
            '/admin', '/admin/pesanan', '/admin/produk', '/admin/produk/tambah', '/admin/voucher',
            '/admin/pelanggan', '/admin/pengaturan', '/admin/pengiriman', '/admin/laporan',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
