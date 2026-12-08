<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    protected static array $cache = [];

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    public static function get(string $key, $default = null)
    {
        if (!array_key_exists($key, self::$cache)) {
            $setting = self::where('key', $key)->first();
            self::$cache[$key] = $setting ? $setting->value : null;
        }

        return self::$cache[$key] ?? $default;
    }

    public static function getInt(string $key, int $default): int
    {
        $val = self::get($key);
        if ($val === null || !is_numeric($val)) {
            return $default;
        }

        return max(1, (int) $val);
    }

    public static function getBool(string $key, bool $default = true): bool
    {
        $val = self::get($key);
        if ($val === null || $val === '') {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function set(string $key, $value, string $group = 'general', ?string $description = null)
    {
        self::$cache[$key] = $value;

        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'description' => $description]
        );
    }
}
