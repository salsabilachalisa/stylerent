<?php

namespace App\Services;

/**
 * Perhitungan ketersediaan (PHP murni).
 * $bookings: daftar pemesanan aktif untuk satu produk+ukuran: [['start' => 'Y-m-d', 'end' => 'Y-m-d'], ...]
 * Setiap pemesanan memblokir satu unit dari tanggal mulai sampai tanggal selesai + jeda pencucian.
 */
class Availability
{
    public static function used(array $bookings, string $start, string $end): int
    {
        $s = (int) RentalRules::dayNum($start);
        $e = (int) RentalRules::dayNum($end) + RentalRules::BUFFER;
        $used = 0;
        foreach ($bookings as $b) {
            $bs = (int) RentalRules::dayNum($b['start']);
            $be = (int) RentalRules::dayNum($b['end']) + RentalRules::BUFFER;
            if ($s < $be && $bs < $e) {
                $used++;
            }
        }
        return $used;
    }

    public static function free(int $stock, array $bookings, string $start, string $end): int
    {
        return max(0, $stock - self::used($bookings, $start, $end));
    }

    /** Tanggal mulai terdekat (>= $from) yang masih tersedia untuk durasi $days; null bila tidak ada. */
    public static function nextStart(int $stock, array $bookings, int $days, string $from): ?string
    {
        for ($i = 0; $i <= RentalRules::MAX_AHEAD; $i++) {
            $s = RentalRules::addDays($from, $i);
            if (self::free($stock, $bookings, $s, RentalRules::addDays($s, $days)) > 0) {
                return $s;
            }
        }
        return null;
    }
}
