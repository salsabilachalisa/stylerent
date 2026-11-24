<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'date',
    ];

    /** Voucher bisa dipakai: aktif, belum kedaluwarsa, kuota masih ada. */
    public function isUsable(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->endOfDay()->isPast()) {
            return false;
        }
        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return false;
        }
        return true;
    }

    public function toRule(): array
    {
        return [
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'max_discount' => $this->max_discount,
            'min_subtotal' => $this->min_subtotal,
        ];
    }

    public function description(): string
    {
        $v = $this->type === 'percent'
            ? 'Diskon ' . $this->value . '%' . ($this->max_discount ? ' (maks. Rp ' . number_format($this->max_discount, 0, ',', '.') . ')' : '')
            : 'Potongan Rp ' . number_format($this->value, 0, ',', '.');
        return $v . ($this->min_subtotal ? ', min. sewa Rp ' . number_format($this->min_subtotal, 0, ',', '.') : '');
    }
}
