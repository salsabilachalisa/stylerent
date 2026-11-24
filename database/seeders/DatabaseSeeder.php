<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use App\Services\RentalRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->users();
        $this->settings();
        $this->vouchers();
        $products = $this->products();
        $this->sampleOrders($products);
    }

    private function users(): void
    {
        User::updateOrCreate(['email' => 'admin@stylerent.test'], [
            'name' => 'Pemilik StyleRent', 'password' => Hash::make('admin12345'), 'role' => 'admin', 'phone' => '081234567890',
        ]);
        User::updateOrCreate(['email' => 'pelanggan@stylerent.test'], [
            'name' => 'Pelanggan Demo', 'password' => Hash::make('pelanggan123'), 'role' => 'customer',
            'phone' => '081298765432', 'address' => 'Jl. Merdeka No. 10, Kecamatan Ilir Barat I, Palembang',
        ]);
    }

    private function settings(): void
    {
        $defaults = [
            'store_name' => 'StyleRent',
            'tagline' => 'Luxury Apparel & Footwear',
            'address' => 'Jl. Srijaya Negara, Bukit Besar, Kec. Ilir Barat I, Kota Palembang, Sumatera Selatan, 30128',
            'phone' => '083170953727',
            'email' => 'halo@stylerent.test',
            'bank_name' => 'MANDIRI',
            'bank_account_number' => '1690004544810',
            'bank_account_name' => 'StyleRent',
            'payment_window_minutes' => '120',
            'late_fee_percent' => '50',
        ];
        foreach ($defaults as $k => $v) {
            if (Setting::get($k) === null) {
                Setting::put($k, $v);
            }
        }
    }

    private function vouchers(): void
    {
        Voucher::updateOrCreate(['code' => 'STYLERENT10'], [
            'type' => 'percent', 'value' => 10, 'max_discount' => 50000, 'min_subtotal' => 200000, 'is_active' => true,
        ]);
        Voucher::updateOrCreate(['code' => 'HEMAT30'], [
            'type' => 'flat', 'value' => 30000, 'min_subtotal' => 300000, 'is_active' => true,
        ]);
    }

    /** @return array<string, Product> keyed by slug */
    private function products(): array
    {
        $rows = [
            ['Jas Tuxedo Putih Formal', 'Jas & Tuxedo', 'Pria', 400000, 150000, 'jas-tuxedo', ['S' => 1, 'M' => 2, 'L' => 2, 'XL' => 1],
                'Setelan jas tuxedo putih elegan lengkap dengan rompi, dasi kupu-kupu hitam, dan celana formal. Cocok untuk pernikahan dan gala dinner.'],
            ['Gaun Malam Maroon Velvet', 'Gaun Malam', 'Wanita', 500000, 200000, 'gaun-maroon', ['S' => 1, 'M' => 1, 'L' => 1],
                'Gaun malam strapless berbahan beludru maroon mewah dengan aksen pita satin drapery yang menjuntai anggun.'],
            ['Kebaya Payet Mewah', 'Kebaya Modern', 'Wanita', 350000, 150000, 'kebaya-payet', ['S' => 1, 'M' => 2, 'L' => 1, 'XL' => 1],
                'Kebaya modern berkerah tinggi penuh taburan payet kristal silver dan emas yang memukau untuk acara lamaran maupun resepsi.'],
            ['Sepatu Pantofel Kulit Hitam', 'Sepatu Pantofel', 'Pria', 120000, 75000, 'sepatu-pantofel', ['40' => 1, '41' => 2, '42' => 2, '43' => 1, '44' => 1],
                'Sepatu Oxford kulit hitam klasik dengan siluet ramping dan sol empuk untuk kenyamanan acara formal seharian.'],
            ['Sepatu Hak Tinggi Brokat Payet', 'High Heels', 'Wanita', 135000, 75000, 'high-heels', ['36' => 1, '37' => 1, '38' => 2, '39' => 1, '40' => 1],
                'High heels bridal berbalut renda brokat mutiara dengan strap pergelangan kaki berhias pita satin putih gading.'],
            ['Gaun Malam Satin Cokelat', 'Gaun Malam', 'Wanita', 450000, 150000, 'gaun-coklat', ['S' => 1, 'M' => 1, 'L' => 1],
                'Gaun malam off-shoulder berlengan panjang berbahan satin sutra cokelat tua dengan aksen lipit elegan di pinggang.'],
            ['Gaun Pengantin White Elegance', 'Dress Formal', 'Wanita', 750000, 250000, 'gaun-pengantin', ['S' => 1, 'M' => 2, 'L' => 1],
                'Gaun pengantin putih bersih berpotongan mermaid dengan detail drapery bahu dan lengan lonceng berlapis yang anggun.'],
            ['Kebaya Modern Pink Floral', 'Kebaya Modern', 'Wanita', 300000, 150000, 'kebaya-pink', ['S' => 1, 'M' => 2, 'L' => 1, 'XL' => 1],
                'Kebaya modern bernuansa pink pastel dengan bordir bunga 3D dan aksen tile kupu-kupu asimetris yang manis.'],
        ];

        $out = [];
        foreach ($rows as [$name, $cat, $gender, $price, $deposit, $img, $sizes, $desc]) {
            $p = Product::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'category' => $cat, 'gender' => $gender, 'price' => $price, 'deposit' => $deposit,
                'description' => $desc, 'image' => 'images/sample/' . $img . '.png', 'is_active' => true,
            ]);
            foreach ($sizes as $size => $stock) {
                $p->sizes()->updateOrCreate(['size' => (string) $size], ['stock' => $stock]);
            }
            $out[$p->slug] = $p;
        }
        return $out;
    }

    /** Pesanan contoh agar ketersediaan, dashboard, dan alur status bisa didemokan. */
    private function sampleOrders(array $products): void
    {
        if (Order::count() > 0) {
            return;
        }
        $today = RentalRules::today();
        $d = fn (int $n) => RentalRules::addDays($today, $n);

        $other = User::updateOrCreate(['email' => 'contoh@stylerent.test'], [
            'name' => 'Pelanggan Contoh', 'password' => Hash::make(Str::random(24)), 'role' => 'customer', 'phone' => '081311112222',
        ]);
        $demo = User::where('email', 'pelanggan@stylerent.test')->first();

        // [pemilik, produk, ukuran, mulai, selesai, status]
        $plans = [
            [$other, 'jas-tuxedo-putih-formal', 'M', 3, 5, 'dibayar'],
            [$other, 'jas-tuxedo-putih-formal', 'M', 4, 6, 'dikirim'],
            [$other, 'gaun-malam-maroon-velvet', 'M', 2, 6, 'dibayar'],
            [$other, 'sepatu-pantofel-kulit-hitam', '42', 3, 4, 'dibayar'],
            [$other, 'sepatu-pantofel-kulit-hitam', '42', 3, 5, 'dibayar'],
            [$other, 'gaun-malam-satin-cokelat', 'L', 1, 4, 'dikirim'],
            [$demo, 'kebaya-payet-mewah', 'M', -9, -7, 'selesai'],
            [$other, 'kebaya-payet-mewah', 'S', -6, -2, 'disewa'], // contoh terlambat 2 hari (demo denda)
        ];

        foreach ($plans as $i => [$user, $slug, $size, $a, $b, $status]) {
            $p = $products[$slug];
            $days = max(1, $b - $a);
            $subtotal = $p->price * $days;
            $order = Order::create([
                'code' => 'SR' . date('ymd') . 'D' . ($i + 1) . strtoupper(Str::random(2)),
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'phone' => $user->phone ?: '081200000000',
                'address' => $user->address ?: 'Palembang, Sumatera Selatan (alamat contoh)',
                'status' => $status,
                'payment_method' => 'transfer',
                'subtotal' => $subtotal,
                'deposit_total' => $p->deposit,
                'discount' => 0,
                'total' => $subtotal + $p->deposit,
                'paid_at' => now()->subDays(1),
                'shipped_at' => in_array($status, ['dikirim', 'disewa', 'selesai'], true) ? now()->subDays(1) : null,
                'deposit_refund' => $status === 'selesai' ? $p->deposit : null,
            ]);
            $order->items()->create([
                'product_id' => $p->id, 'product_name' => $p->name, 'size' => $size,
                'start_date' => $d($a), 'end_date' => $d($b), 'days' => $days,
                'price' => $p->price, 'deposit' => $p->deposit, 'image' => $p->image,
            ]);
        }
    }
}