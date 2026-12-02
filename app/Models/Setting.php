<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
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
    }

    /**
     * @return array<string, ?string>
     */
    private static function allCached(): array
    {
        if (! app()->bound('app_settings_map')) {
            app()->instance('app_settings_map', static::pluck('value', 'key')->all());
        }

        return app('app_settings_map');
    }
}
