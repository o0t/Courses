<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Platform settings the admin can change without a deploy: one row per key, the value stored as JSON.
 */
class Setting extends Model
{
    private const CACHE_KEY = 'platform-settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->get()->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->value])->all());

        return $all[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * A text setting stored per language, e.g. {"en": "...", "ar": "..."}, in the current language.
     */
    public static function text(string $key, string $default = ''): string
    {
        $value = static::get($key);

        if (! is_array($value)) {
            return $default;
        }

        return (string) ($value[app()->getLocale()] ?? $value['en'] ?? $default);
    }
}
