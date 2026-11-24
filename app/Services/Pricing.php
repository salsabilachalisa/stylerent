<?php

namespace App\Services;

/** Perhitungan harga & voucher (PHP murni). */
class Pricing
{
    /**
     * @param array $items   [['price' => int, 'deposit' => int, 'days' => int], ...]
     * @param array|null $voucher ['code','type' => percent|flat,'value','max_discount','min_subtotal'] atau null
     */
    public static function compute(array $items, ?array $voucher): array
    {
        $subtotal = 0;
        $deposit = 0;
        foreach ($items as $it) {
            $subtotal += (int) $it['price'] * (int) $it['days'];
            $deposit += (int) $it['deposit'];
        }

        $discount = 0;
        $ok = false;
        $message = '';
        if ($voucher) {
            $min = (int) ($voucher['min_subtotal'] ?? 0);
            if ($subtotal < $min) {
                $message = 'Voucher ' . $voucher['code'] . ' butuh subtotal sewa minimal Rp ' . number_format($min, 0, ',', '.') . '.';
            } else {
                $ok = true;
                if ($voucher['type'] === 'percent') {
                    $discount = (int) round($subtotal * ((int) $voucher['value']) / 100);
                    if (!empty($voucher['max_discount'])) {
                        $discount = min($discount, (int) $voucher['max_discount']);
                    }
                } else {
                    $discount = (int) $voucher['value'];
                }
                $discount = min($discount, $subtotal);
            }
        }

        return [
            'subtotal' => $subtotal,
            'deposit' => $deposit,
            'discount' => $discount,
            'total' => $subtotal + $deposit - $discount,
            'voucher_ok' => $ok,
            'voucher_message' => $message,
        ];
    }
}
