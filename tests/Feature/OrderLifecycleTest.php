<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class OrderLifecycleTest extends StyleRentTestCase
{
    public function test_unggah_bukti_mengubah_status_menjadi_menunggu_verifikasi(): void
    {
        $u = $this->customer();
        $o = $this->order($u, $this->product(), 'M', 3, 5, 'menunggu_pembayaran', ['expires_at' => now()->addHours(2)]);

        $this->actingAs($u)->post('/pesanan/' . $o->code . '/bukti', ['proof' => UploadedFile::fake()->image('bukti.png'), 'sender_name' => 'Vio'])
            ->assertSessionHas('success');

        $o->refresh();
        $this->assertSame('menunggu_verifikasi', $o->status);
        $this->assertTrue(Storage::disk('local')->exists($o->proof_path));
    }

    public function test_pelanggan_tidak_bisa_membuka_pesanan_milik_orang_lain(): void
    {
        $o = $this->order($this->customer(), $this->product(), 'M', 3, 5);
        $this->actingAs($this->customer())->get('/pesanan/' . $o->code)->assertNotFound();
    }

    public function test_pesanan_lewat_batas_bayar_kedaluwarsa_dan_stok_kembali(): void
    {
        $p = $this->product(['M' => 1]);
        $u = $this->customer();
        $o = $this->order($u, $p, 'M', 3, 5, 'menunggu_pembayaran', ['expires_at' => now()->subMinute()]);

        $this->actingAs($u)->get('/pesanan/' . $o->code)->assertOk();
        $this->assertSame('kedaluwarsa', $o->fresh()->status);

        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(3), 'end' => $this->day(5)])
            ->assertRedirect('/keranjang');
    }

    public function test_admin_menjalankan_alur_penuh_hingga_selesai(): void
    {
        $u = $this->customer();
        $o = $this->order($u, $this->product(['M' => 1], 200000, 100000), 'M', 3, 5, 'menunggu_verifikasi');
        $this->actingAs($this->admin());

        foreach (['dibayar', 'dikirim', 'disewa', 'dikembalikan', 'selesai'] as $status) {
            $this->post('/admin/pesanan/' . $o->code . '/status', ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $o->fresh()->status);
        }
        $o->refresh();
        $this->assertNotNull($o->shipped_at);
        $this->assertNotNull($o->returned_at);
        $this->assertSame(0, (int) $o->late_fee);
        $this->assertSame(100000, (int) $o->deposit_refund, 'Tepat waktu: deposit kembali penuh');
    }

    public function test_perpindahan_status_yang_tidak_diizinkan_ditolak(): void
    {
        $o = $this->order($this->customer(), $this->product(), 'M', 3, 5, 'dibayar');
        $this->actingAs($this->admin())->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'selesai'])->assertSessionHas('error');
        $this->assertSame('dibayar', $o->fresh()->status);
    }

    public function test_bukti_ditolak_mengembalikan_ke_menunggu_pembayaran_dengan_alasan(): void
    {
        $o = $this->order($this->customer(), $this->product(), 'M', 3, 5, 'menunggu_verifikasi', ['proof_path' => 'proofs/x.png']);
        $this->actingAs($this->admin())->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'menunggu_pembayaran', 'payment_note' => 'Nominal kurang'])
            ->assertSessionHas('success');
        $o->refresh();
        $this->assertSame('menunggu_pembayaran', $o->status);
        $this->assertSame('Nominal kurang', $o->payment_note);
        $this->assertNotNull($o->expires_at);
    }

    public function test_denda_keterlambatan_dihitung_dan_dipotong_dari_deposit(): void
    {
        // Harga 250.000/hari, sewa berakhir 2 hari lalu, denda bawaan 50% per hari terlambat.
        $o = $this->order($this->customer(), $this->product(['M' => 1], 250000, 150000), 'M', -6, -2, 'disewa');
        $this->actingAs($this->admin());

        $this->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'dikembalikan'])->assertSessionHas('success');
        $this->assertSame(250000, (int) $o->fresh()->late_fee);        // 2 hari x 50% x 250.000

        $this->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'selesai'])->assertSessionHas('success');
        $this->assertSame(0, (int) $o->fresh()->deposit_refund);       // deposit 150.000 habis oleh denda 250.000
    }

    public function test_denda_bisa_diubah_manual_oleh_admin(): void
    {
        $o = $this->order($this->customer(), $this->product(['M' => 1], 250000, 150000), 'M', -6, -2, 'disewa');
        $this->actingAs($this->admin())->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'dikembalikan', 'late_fee' => 50000]);
        $this->assertSame(50000, (int) $o->fresh()->late_fee);
        $this->post('/admin/pesanan/' . $o->code . '/status', ['status' => 'selesai']);
        $this->assertSame(100000, (int) $o->fresh()->deposit_refund);   // 150.000 - 50.000
    }

    public function test_ulasan_hanya_bisa_setelah_selesai_dan_rating_wajib_1_sampai_5(): void
    {
        $u = $this->customer();
        $p = $this->product();
        $belum = $this->order($u, $p, 'M', 3, 5, 'dibayar');
        $selesai = $this->order($u, $p, 'M', 10, 12, 'selesai', ['deposit_refund' => 100000]);
        $this->actingAs($u);

        $this->post('/pesanan/' . $belum->code . '/ulasan', ['product_id' => $p->id, 'rating' => 5])->assertSessionHas('error');
        $this->post('/pesanan/' . $selesai->code . '/ulasan', ['product_id' => $p->id, 'rating' => 9])->assertSessionHasErrors('rating');
        $this->post('/pesanan/' . $selesai->code . '/ulasan', ['product_id' => $p->id, 'rating' => 5, 'comment' => 'Bagus sekali'])->assertSessionHas('success');
        $this->assertSame(1, Review::count());
    }

    public function test_laporan_keuangan_menghitung_pendapatan_bulan_ini_dan_ekspor_csv(): void
    {
        $p = $this->product(['M' => 2], 200000, 100000);
        // 2 hari x 200.000 = 400.000, diskon 40.000, denda 25.000 -> pendapatan bersih 385.000
        $this->order($this->customer(), $p, 'M', 3, 5, 'selesai', ['discount' => 40000, 'late_fee' => 25000, 'deposit_refund' => 75000]);
        $this->actingAs($this->admin());

        $this->get('/admin/laporan')->assertOk()->assertSee('385.000');

        $csv = $this->get('/admin/laporan-ekspor?bulan=' . now()->format('Y-m'));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('385000', $csv->streamedContent());
    }

    public function test_admin_dapat_membuka_invoice_pesanan_yang_sudah_dibayar_tetapi_tidak_yang_belum(): void
    {
        $u = $this->customer();
        $dibayar = $this->order($u, $this->product(), 'M', 3, 5, 'dibayar');
        $belum = $this->order($u, $this->product(), 'M', 3, 5, 'menunggu_pembayaran', ['expires_at' => now()->addHour()]);

        $this->actingAs($this->admin());
        $this->get('/admin/pesanan/' . $dibayar->code . '/invoice')->assertOk()->assertSee($dibayar->code);
        $this->get('/admin/pesanan/' . $belum->code . '/invoice')->assertNotFound();
    }

    public function test_bulan_laporan_tidak_valid_tidak_menyebabkan_error(): void
    {
        $this->actingAs($this->admin())->get('/admin/laporan?bulan=ngawur')->assertOk();
    }
}
