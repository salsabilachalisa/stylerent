<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'returned_at' => 'datetime',
        'proof_uploaded_at' => 'datetime',
    ];

    public const LABELS = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'dibayar' => 'Dibayar',
        'dikirim' => 'Dikirim',
        'disewa' => 'Sedang Disewa',
        'dikembalikan' => 'Dikembalikan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    /** Status yang masih memblokir stok. */
    public const HOLDING = ['menunggu_pembayaran', 'menunggu_verifikasi', 'dibayar', 'dikirim', 'disewa'];

    /** Status yang berarti pembayaran sudah diverifikasi. */
    public const PAID = ['dibayar', 'dikirim', 'disewa', 'dikembalikan', 'selesai'];

    /** Perpindahan status yang diizinkan untuk admin. */
    public const NEXT = [
        'menunggu_pembayaran' => ['dibayar', 'dibatalkan'],
        'menunggu_verifikasi' => ['dibayar', 'menunggu_pembayaran', 'dibatalkan'],
        'dibayar' => ['dikirim', 'dibatalkan'],
        'dikirim' => ['disewa'],
        'disewa' => ['dikembalikan'],
        'dikembalikan' => ['selesai'],
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function isPaid(): bool
    {
        return in_array($this->status, self::PAID, true);
    }

    public function methodLabel(): string
    {
        return $this->payment_method === 'qris' ? 'QRIS' : 'Transfer Bank';
    }

    /** Tandai pesanan yang lewat batas bayar sebagai kedaluwarsa. */
    public static function expireOverdue(): void
    {
        static::where('status', 'menunggu_pembayaran')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'kedaluwarsa']);
    }
}
