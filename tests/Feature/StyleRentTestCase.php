<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\RentalRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Dasar semua Feature Test StyleRent.
 *
 * PENGAMAN: RefreshDatabase menghapus seluruh tabel. Tes hanya dijalankan bila koneksi
 * database adalah SQLite (bawaan phpunit.xml Laravel: sqlite :memory:), sehingga data
 * MySQL Anda di XAMPP tidak pernah tersentuh.
 */
abstract class StyleRentTestCase extends TestCase
{
    use RefreshDatabase {
        refreshTestDatabase as protected baseRefreshTestDatabase;
    }

    protected function refreshTestDatabase()
    {
        $driver = config('database.connections.' . config('database.default') . '.driver');
        if ($driver !== 'sqlite') {
            $this->markTestSkipped(
                'Tes dilewati demi keamanan: koneksi database "' . $driver . '" bukan SQLite. '
                . 'Pastikan phpunit.xml berisi DB_CONNECTION=sqlite dan DB_DATABASE=:memory: dan ekstensi pdo_sqlite aktif.'
            );
        }
        $this->baseRefreshTestDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
    }

    protected function day(int $offset): string
    {
        return RentalRules::addDays(RentalRules::today(), $offset);
    }

    protected function customer(array $attrs = []): User
    {
        return User::create($attrs + [
            'name' => 'Pelanggan Uji',
            'email' => 'uji' . Str::random(6) . '@example.test',
            'phone' => '081234567890',
            'password' => Hash::make('rahasia123'),
            'role' => 'customer',
        ]);
    }

    protected function admin(): User
    {
        return $this->customer(['name' => 'Admin Uji', 'email' => 'admin' . Str::random(6) . '@example.test', 'role' => 'admin']);
    }

    protected function product(array $sizes = ['M' => 1], int $price = 200000, int $deposit = 100000): Product
    {
        $p = Product::create([
            'name' => 'Gaun Uji ' . Str::random(4),
            'slug' => 'gaun-uji-' . Str::lower(Str::random(6)),
            'category' => 'Gaun Malam',
            'gender' => 'Wanita',
            'price' => $price,
            'deposit' => $deposit,
            'description' => 'Produk untuk pengujian.',
            'is_active' => true,
        ]);
        foreach ($sizes as $size => $stock) {
            $p->sizes()->create(['size' => (string) $size, 'stock' => $stock]);
        }
        return $p;
    }

    /** Buat pesanan langsung di database (tanpa lewat checkout). Offset = hari dari hari ini. */
    protected function order(User $user, Product $product, string $size, int $startOffset, int $endOffset, string $status = 'dibayar', array $extra = []): Order
    {
        $days = max(1, $endOffset - $startOffset);
        $order = Order::create($extra + [
            'code' => 'SRT' . strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1, Palembang (alamat uji)',
            'status' => $status,
            'payment_method' => 'transfer',
            'subtotal' => $product->price * $days,
            'deposit_total' => $product->deposit,
            'discount' => 0,
            'total' => $product->price * $days + $product->deposit,
            'paid_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'size' => $size,
            'start_date' => $this->day($startOffset),
            'end_date' => $this->day($endOffset),
            'days' => $days,
            'price' => $product->price,
            'deposit' => $product->deposit,
            'image' => $product->image,
        ]);
        return $order;
    }

    /** Isi keranjang sesi langsung. */
    protected function withCart(array $items): static
    {
        $cart = [];
        foreach ($items as [$product, $size, $startOffset, $endOffset]) {
            $cart[] = ['key' => (string) Str::uuid(), 'product_id' => $product->id, 'size' => $size, 'start' => $this->day($startOffset), 'end' => $this->day($endOffset)];
        }
        return $this->withSession(['cart' => $cart]);
    }
}
