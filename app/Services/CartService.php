<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Support\Str;

/** Keranjang disimpan di session (daftar item sewa + kode voucher). */
class CartService
{
    public static function raw(): array
    {
        return array_values(session('cart', []));
    }

    public static function count(): int
    {
        return count(self::raw());
    }

    public static function add(int $productId, string $size, string $start, string $end): void
    {
        $items = self::raw();
        $items[] = [
            'key' => (string) Str::uuid(),
            'product_id' => $productId,
            'size' => $size,
            'start' => $start,
            'end' => $end,
        ];
        session(['cart' => $items]);
    }

    public static function remove(string $key): void
    {
        session(['cart' => array_values(array_filter(self::raw(), fn ($i) => $i['key'] !== $key))]);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'voucher']);
    }

    /** Pemesanan dari isi keranjang untuk produk+ukuran tertentu (sebagai pemblokir stok). */
    public static function holdsFor(int $productId, string $size): array
    {
        $out = [];
        foreach (self::raw() as $i) {
            if ((int) $i['product_id'] === $productId && $i['size'] === $size) {
                $out[] = ['start' => $i['start'], 'end' => $i['end']];
            }
        }
        return $out;
    }

    /** Item keranjang lengkap dengan produk, harga, dan masalah (bila ada). */
    public static function lines(): array
    {
        $items = self::raw();
        if (!$items) {
            return [];
        }
        $products = Product::with('sizes')->whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');

        $accepted = [];
        $out = [];
        foreach ($items as $it) {
            $p = $products->get($it['product_id']);
            $problem = null;
            $days = 1;

            if (!$p || !$p->is_active) {
                $problem = 'Produk ini tidak lagi tersedia.';
            } elseif ($err = RentalRules::validate($it['start'], $it['end'])) {
                $problem = $err;
            } else {
                $days = RentalRules::days($it['start'], $it['end']);
                $k = $p->id . '|' . $it['size'];
                $free = StockService::free($p, $it['size'], $it['start'], $it['end'], $accepted[$k] ?? []);
                if ($free < 1) {
                    $problem = 'Item ini tidak lagi tersedia pada tanggal tersebut.';
                } else {
                    $accepted[$k][] = ['start' => $it['start'], 'end' => $it['end']];
                }
            }

            $out[] = [
                'key' => $it['key'],
                'product' => $p,
                'size' => $it['size'],
                'start' => $it['start'],
                'end' => $it['end'],
                'days' => $days,
                'price' => $p ? (int) $p->price : 0,
                'deposit' => $p ? (int) $p->deposit : 0,
                'problem' => $problem,
            ];
        }
        return $out;
    }

    public static function voucher(): ?Voucher
    {
        $code = session('voucher');
        if (!$code) {
            return null;
        }
        $v = Voucher::where('code', $code)->first();
        return ($v && $v->isUsable()) ? $v : null;
    }

    /** Ringkasan: baris item, harga, voucher, dan apakah ada masalah. */
    public static function summary(): array
    {
        $lines = self::lines();
        $voucher = self::voucher();
        $pricing = Pricing::compute($lines, $voucher ? $voucher->toRule() : null);
        return [
            'lines' => $lines,
            'voucher' => $voucher,
            'pricing' => $pricing,
            'has_problem' => (bool) array_filter($lines, fn ($l) => $l['problem']),
        ];
    }
}
