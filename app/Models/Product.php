<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'gender', 'price', 'deposit', 'description', 'image', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** URL produk memakai slug, bukan id. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getImageUrlAttribute(): string
    {
        $img = $this->image;
        if (!$img) {
            return asset('images/sample/default.svg');
        }
        if (str_starts_with($img, 'http')) {
            return $img;
        }
        return asset($img);
    }
}
