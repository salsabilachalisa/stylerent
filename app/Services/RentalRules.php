<?php

namespace App\Services;

/**
 * Aturan sewa & util tanggal. PHP murni (tanpa dependensi Laravel) agar mudah diuji.
 * Semua tanggal berupa string 'YYYY-MM-DD'.
 */
class RentalRules
{
    public const MAX_DAYS = 14;       // durasi sewa maksimal
    public const MAX_AHEAD = 180;     // tanggal mulai maksimal (hari dari sekarang)
    public const BUFFER = 1;          // jeda pencucian setelah sewa selesai (hari)
    public const TIMEZONE = 'Asia/Jakarta';

    public static function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE)))->format('Y-m-d');
    }

    public static function dayNum(?string $date): ?int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $m)) {
            return null;
        }
        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return intdiv(gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]), 86400);
    }

    public static function addDays(string $date, int $n): string
    {
        return gmdate('Y-m-d', ((int) self::dayNum($date) + $n) * 86400);
    }

    public static function days(string $start, string $end): int
    {
        return max(1, (int) self::dayNum($end) - (int) self::dayNum($start));
    }

    public static function minStart(): string
    {
        return self::addDays(self::today(), 1);
    }

    public static function maxStart(): string
    {
        return self::addDays(self::today(), self::MAX_AHEAD);
    }

    /** Mengembalikan pesan error (string) atau null bila tanggal valid. */
    public static function validate(?string $start, ?string $end): ?string
    {
        $s = self::dayNum($start);
        $e = self::dayNum($end);
        if ($s === null || $e === null) {
            return 'Tanggal tidak valid. Pilih tanggal dari kalender.';
        }
        if ($start < self::minStart()) {
            return 'Tanggal mulai paling cepat besok.';
        }
        if ($start > self::maxStart()) {
            return 'Tanggal mulai maksimal ' . self::MAX_AHEAD . ' hari dari sekarang.';
        }
        if ($e <= $s) {
            return 'Tanggal selesai harus setelah tanggal mulai.';
        }
        if ($e - $s > self::MAX_DAYS) {
            return 'Durasi sewa maksimal ' . self::MAX_DAYS . ' hari.';
        }
        return null;
    }
}
