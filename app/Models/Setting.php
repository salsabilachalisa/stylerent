<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'name';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['name', 'value'];

    private static ?array $cache = null;

    public static function all_(): array
    {
        if (self::$cache === null) {
            self::$cache = static::query()->pluck('value', 'name')->all();
        }
        return self::$cache;
    }

    public static function get(string $name, $default = null)
    {
        $all = self::all_();
        $v = $all[$name] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(string $name, $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
        self::$cache = null;
    }
}
