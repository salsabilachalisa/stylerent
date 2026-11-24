<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Voucher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CheckoutTest extends StyleRentTestCase
{
    private function checkoutData(array $over = []): array
    {
        return $over + [
            'customer_name' => 'Vio Penyewa',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 10, Palembang',
            'payment_method' => 'transfer',
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'agree' => '1',
        ];
    }

    public function test_tambah_ke_keranjang_berhasil_untuk_tanggal_valid(): void
    {
        $p = $this->product(['M' => 1]);
        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(3), 'end' => $this->day(5)])
            ->assertRedirect('/keranjang');
        $this->assertCount(1, session('cart'));
    }

    public function test_tanggal_mulai_hari_ini_atau_durasi_lebih_dari_14_hari_ditolak(): void
    {
        $p = $this->product(['M' => 1]);
        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(0), 'end' => $this->day(2)])
            ->assertSessionHas('error');
        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(2), 'end' => $this->day(20)])
            ->assertSessionHas('error');
        $this->assertEmpty(session('cart', []));
    }

    public function test_ukuran_yang_sudah_dipesan_pada_tanggal_itu_ditolak(): void
    {
        $p = $this->product(['M' => 1]);
        $this->order($this->customer(), $p, 'M', 3, 6, 'dibayar');

        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(4), 'end' => $this->day(5)])
            ->assertSessionHas('error');
        // Tanggal sesudah jeda pencucian 1 hari boleh
        $this->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(8), 'end' => $this->day(10)])
            ->assertRedirect('/keranjang');
    }

    public function test_checkout_wajib_login(): void
    {
        $p = $this->product();
        $this->withCart([[$p, 'M', 3, 5]])->post('/checkout', $this->checkoutData())->assertRedirect('/masuk');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_membuat_pesanan_menahan_stok_dan_menyimpan_ktp_secara_privat(): void
    {
        $p = $this->product(['M' => 1], 200000, 100000);
        $u = $this->customer();

        $res = $this->actingAs($u)->withCart([[$p, 'M', 3, 5]])->post('/checkout', $this->checkoutData());

        $order = Order::first();
        $this->assertNotNull($order);
        $res->assertRedirect('/pesanan/' . $order->code);
        $this->assertSame('menunggu_pembayaran', $order->status);
        $this->assertSame(400000, (int) $order->subtotal);   // 2 hari x 200.000
        $this->assertSame(100000, (int) $order->deposit_total);
        $this->assertSame(500000, (int) $order->total);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue(Storage::disk('local')->exists($order->ktp_path), 'KTP harus tersimpan di disk privat');
        $this->assertEmpty(session('cart', []), 'Keranjang harus dikosongkan');

        // stok M kini tertahan pada tanggal itu
        $this->actingAs($this->customer())->post('/keranjang', ['product_id' => $p->id, 'size' => 'M', 'start' => $this->day(3), 'end' => $this->day(4)])
            ->assertSessionHas('error');
    }

    public function test_voucher_persen_dipotong_dengan_batas_maksimum(): void
    {
        Voucher::create(['code' => 'UJI10', 'type' => 'percent', 'value' => 10, 'max_discount' => 50000, 'min_subtotal' => 200000, 'is_active' => true, 'used_count' => 0]);
        $p = $this->product(['M' => 1], 200000, 100000);
        $u = $this->customer();

        $this->actingAs($u)->withCart([[$p, 'M', 3, 5]])->post('/keranjang/voucher', ['code' => 'uji10'])->assertSessionHas('success');
        $this->post('/checkout', $this->checkoutData())->assertRedirect();

        $order = Order::first();
        $this->assertSame(40000, (int) $order->discount);        // 10% x 400.000
        $this->assertSame(460000, (int) $order->total);          // 400.000 + 100.000 - 40.000
        $this->assertSame('UJI10', $order->voucher_code);
        $this->assertSame(1, (int) Voucher::first()->used_count);
    }

    public function test_dua_pembeli_tidak_bisa_mengambil_unit_terakhir_yang_sama(): void
    {
        $p = $this->product(['M' => 1]);
        $a = $this->customer();
        $b = $this->customer();

        // Keduanya sudah punya item di keranjang sebelum ada yang checkout.
        $this->actingAs($a)->withCart([[$p, 'M', 3, 5]])->post('/checkout', $this->checkoutData())->assertRedirect();
        $this->assertSame(1, Order::count());

        $this->flushSession();
        $this->actingAs($b)->withCart([[$p, 'M', 4, 6]])->post('/checkout', $this->checkoutData())->assertRedirect('/keranjang');
        $this->assertSame(1, Order::count(), 'Pesanan kedua tidak boleh terbentuk');
    }

    public function test_validasi_form_checkout(): void
    {
        $p = $this->product();
        $this->actingAs($this->customer())->withCart([[$p, 'M', 3, 5]])
            ->post('/checkout', $this->checkoutData(['phone' => '12345', 'agree' => null, 'address' => 'pendek']))
            ->assertSessionHasErrors(['phone', 'agree', 'address']);
        $this->assertSame(0, Order::count());
    }
}
