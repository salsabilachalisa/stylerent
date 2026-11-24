<?php

namespace App\Support;

/** Format tampilan: rupiah & tanggal Indonesia. */
class Fmt
{
    private const MONTHS = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function rupiah($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    public static function date($d): string
    {
        if (!$d) {
            return '-';
        }
        $t = $d instanceof \DateTimeInterface ? $d : new \DateTimeImmutable((string) $d);
        return $t->format('j') . ' ' . self::MONTHS[(int) $t->format('n')] . ' ' . $t->format('Y');
    }

    public static function datetime($d): string
    {
        if (!$d) {
            return '-';
        }
        $t = $d instanceof \DateTimeInterface ? $d : new \DateTimeImmutable((string) $d);
        return self::date($t) . ' ' . $t->format('H:i');
    }
}
