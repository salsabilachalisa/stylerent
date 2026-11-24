<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

/** Ketersediaan stok berdasarkan pesanan aktif di database. */
class StockService
{
    /** Pemesanan aktif untuk produk+ukuran: [['start' => 'Y-m-d', 'end' => 'Y-m-d'], ...] */
    public static function bookings(int $productId, string $size): array
    {
        return OrderItem::where('product_id', $productId)
            ->where('size', $size)
            ->whereHas('order', function ($q) {
                $q->whereIn('status', Order::HOLDING)
                    ->where(function ($w) {
                        $w->where('status', '!=', 'menunggu_pembayaran')
                            ->orWhere('expires_at', '>', now());
                    });
            })
            ->get(['start_date', 'end_date'])
            ->map(fn ($i) => [
                'start' => $i->start_date->format('Y-m-d'),
                'end' => $i->end_date->format('Y-m-d'),
            ])
            ->all();
    }

    public static function stock(Product $product, string $size): int
    {
        $row = $product->sizes->firstWhere('size', $size);
        return $row ? (int) $row->stock : 0;
    }

    /** Unit yang masih bebas. $extra = pemesanan tambahan (mis. isi keranjang) sebagai pemblokir. */
    public static function free(Product $product, string $size, string $start, string $end, array $extra = []): int
    {
        $stock = self::stock($product, $size);
        if ($stock < 1) {
            return 0;
        }
        $bookings = array_merge(self::bookings($product->id, $size), $extra);
        return Availability::free($stock, $bookings, $start, $end);
    }

    public static function nextStart(Product $product, string $size, int $days, array $extra = []): ?string
    {
        $stock = self::stock($product, $size);
        if ($stock < 1) {
            return null;
        }
        $bookings = array_merge(self::bookings($product->id, $size), $extra);
        return Availability::nextStart($stock, $bookings, $days, RentalRules::minStart());
    }
}
