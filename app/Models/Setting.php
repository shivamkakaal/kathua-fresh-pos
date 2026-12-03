<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    private const CACHE_KEY = 'app_settings_map_v1';

    protected $fillable = ['key', 'value', 'group'];

    public static function get(string $key, $default = null)
    {
        $map = static::allCached();

        return array_key_exists($key, $map) ? $map[$key] : $default;
    }

    public static function set(string $key, $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);

        if (app()->bound('app_settings_map')) {
            $map = app('app_settings_map');
            $map[$key] = $value;
            app()->instance('app_settings_map', $map);
        }

        if (! app()->runningUnitTests()) {
            try {
                Cache::store('file')->forget(self::CACHE_KEY);
            } catch (\Throwable) {
            }
        }
    }

    /**
     * @return array<string, ?string>
     */
    private static function allCached(): array
    {
        if (! app()->bound('app_settings_map')) {
            if (app()->runningUnitTests()) {
                app()->instance('app_settings_map', static::pluck('value', 'key')->all());
            } else {
                try {
                    $map = Cache::store('file')->remember(
                        self::CACHE_KEY,
                        60,
                        fn (): array => static::pluck('value', 'key')->all()
                    );
                } catch (\Throwable) {
                    $map = static::pluck('value', 'key')->all();
                }

                app()->instance('app_settings_map', $map);
            }
        }

        return app('app_settings_map');
    }
}
