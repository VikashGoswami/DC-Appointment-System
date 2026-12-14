<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = self::allCached();

        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget('site_settings.all');
    }

    /**
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        /** @var array<string, string|null> */
        return Cache::remember('site_settings.all', 300, static function (): array {
            return self::query()->pluck('value', 'key')->all();
        });
    }
}
