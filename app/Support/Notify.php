<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Notifikasi pesanan: tautan WhatsApp (wa.me, tanpa API berbayar) dan email.
 * Email memakai konfigurasi MAIL_* di .env; bawaan Laravel = "log" (tertulis di storage/logs/laravel.log).
 */
class Notify
{
    /** Ubah nomor HP Indonesia ke format internasional tanpa tanda + (untuk wa.me). */
    public static function waNumber(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === '') {
            return '';
        }
        if (str_starts_with($d, '0')) {
            return '62' . substr($d, 1);
        }
        if (str_starts_with($d, '62')) {
            return $d;
        }
        if (str_starts_with($d, '8')) {
            return '62' . $d;
        }
        return $d;
    }

    public static function message(Order $order, array $store): string
    {
        $r = fn ($n) => Fmt::rupiah($n);
        $head = 'Halo ' . $order->customer_name . ', ini ' . $store['name'] . '. ';
        $code = ' (pesanan ' . $order->code . ')';

        switch ($order->status) {
            case 'menunggu_pembayaran':
                $batas = $order->expires_at ? ' sebelum ' . Fmt::datetime($order->expires_at) : '';
                return $head . 'Pesanan Anda' . $code . ' menunggu pembayaran ' . $r($order->total) . $batas . '. Transfer ke ' . $store['bank_name'] . ' ' . $store['bank_account_number'] . ' a.n. ' . $store['bank_account_name'] . ', lalu unggah bukti di halaman pesanan.'
                    . ($order->payment_note ? ' Catatan: ' . $order->payment_note : '');
            case 'menunggu_verifikasi':
                return $head . 'Bukti pembayaran' . $code . ' sudah kami terima dan sedang diverifikasi.';
            case 'dibayar':
                return $head . 'Pembayaran' . $code . ' sudah kami verifikasi. Pesanan Anda sedang disiapkan untuk dikirim. Terima kasih!';
            case 'dikirim':
                return $head . 'Pesanan' . $code . ' sedang dalam pengiriman ke alamat Anda. Mohon cek kondisi barang saat diterima.';
            case 'disewa':
                return $head . 'Selamat menikmati sewa Anda' . $code . '. Mohon dikembalikan sesuai tanggal selesai sewa agar tidak terkena denda keterlambatan.';
            case 'dikembalikan':
                $denda = $order->late_fee > 0 ? ' Terdapat denda keterlambatan ' . $r($order->late_fee) . ' yang dipotong dari deposit.' : '';
                return $head . 'Barang' . $code . ' sudah kami terima kembali dan sedang diperiksa.' . $denda;
            case 'selesai':
                return $head . 'Sewa' . $code . ' selesai. Deposit dikembalikan: ' . $r($order->deposit_refund ?? 0)
                    . ($order->late_fee > 0 ? ' (setelah denda keterlambatan ' . $r($order->late_fee) . ')' : '') . '. Terima kasih sudah menyewa, mohon tulis ulasan Anda di halaman pesanan.';
            case 'dibatalkan':
                return $head . 'Pesanan' . $code . ' telah dibatalkan.';
            case 'kedaluwarsa':
                return $head . 'Pesanan' . $code . ' kedaluwarsa karena belum dibayar. Silakan buat pesanan baru jika masih berminat.';
        }
        return $head . 'Informasi mengenai pesanan ' . $order->code . '.';
    }

    /** Tautan WhatsApp ke pelanggan dengan pesan sesuai status (null bila nomor tidak valid). */
    public static function waLink(Order $order, array $store): ?string
    {
        $n = self::waNumber($order->phone);
        return $n === '' ? null : 'https://wa.me/' . $n . '?text=' . rawurlencode(self::message($order, $store));
    }

    /** Tautan WhatsApp dari pelanggan ke toko (null bila nomor toko kosong). */
    public static function storeWaLink(Order $order, array $store): ?string
    {
        $n = self::waNumber($store['phone'] ?? '');
        return $n === '' ? null : 'https://wa.me/' . $n . '?text=' . rawurlencode('Halo ' . $store['name'] . ', saya ' . $order->customer_name . ' ingin menanyakan pesanan ' . $order->code . '.');
    }

    /** Kirim email status pesanan ke akun pelanggan. Gagal kirim tidak mengganggu proses utama. */
    public static function email(Order $order, array $store): bool
    {
        $to = $order->user ? $order->user->email : null;
        if (!$to) {
            return false;
        }
        try {
            $body = self::message($order, $store) . "\n\nLihat detail: " . url('/pesanan/' . $order->code) . "\n\n— " . $store['name'];
            Mail::raw($body, function ($m) use ($to, $order, $store) {
                $m->to($to)->subject('[' . $store['name'] . '] Pesanan ' . $order->code . ' — ' . $order->statusLabel());
            });
            return true;
        } catch (\Throwable $e) {
            Log::warning('Email notifikasi gagal: ' . $e->getMessage());
            return false;
        }
    }
}
