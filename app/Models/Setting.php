<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public $timestamps = false;

    public const DEFAULTS = [
        'jam_masuk' => '07:00',
        'batas_terlambat' => '07:15',
        'batas_scan' => '09:00',
        'alpha_cutoff_time' => '15:00',
        'hari_sekolah' => '1-5',
        'face_threshold' => '0.55',
        'max_percobaan_wajah' => '5',
        'last_processed_date' => null,
    ];

    protected static array $cache = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, static::$cache)) {
            return static::$cache[$key];
        }

        $value = static::query()->where('key', $key)->value('value');

        return static::$cache[$key] = $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);

        static::$cache[$key] = $value;

        Cache::forget('settings');
    }

    public static function flushCache(): void
    {
        static::$cache = [];
    }
}
