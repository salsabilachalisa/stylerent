<?php

namespace App\Services;

/**
 * Denda keterlambatan (PHP murni).
 * Denda per hari terlambat = persen (mis. 50) dari harga sewa harian tiap barang.
 */
class LateFee
{
    /** Jumlah hari terlambat untuk satu tanggal selesai sewa (0 bila tepat waktu / lebih awal). */
    public static function lateDays(string $endDate, string $returnDate): int
    {
        return max(0, (int) RentalRules::dayNum($returnDate) - (int) RentalRules::dayNum($endDate));
    }

    /**
     * @param array $items [['price' => int, 'end_date' => 'Y-m-d'], ...]
     * @return array ['fee' => int, 'max_late_days' => int]
     */
    public static function compute(array $items, string $returnDate, int $percent): array
    {
        $fee = 0;
        $max = 0;
        foreach ($items as $it) {
            $late = self::lateDays($it['end_date'], $returnDate);
            $max = max($max, $late);
            $fee += (int) round(((int) $it['price']) * max(0, $percent) / 100) * $late;
        }
        return ['fee' => $fee, 'max_late_days' => $max];
    }
}
