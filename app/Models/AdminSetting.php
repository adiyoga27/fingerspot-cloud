<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AdminSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'Fingerspot Admin',
        'fingerspot_api_token' => null,
        'timezone' => 'Asia/Makassar',
        'timezone_label' => 'WITA',
        'work_start' => '08:00',
        'work_end' => '17:00',
        'late_tolerance' => '0',
        'work_days' => '1,2,3,4,5,6',
        'notify_on_sync' => '0',
    ];

    public static function allValues(): array
    {
        return Cache::remember('admin_settings', 600, function () {
            try {
                $stored = static::pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                $stored = [];
            }

            return array_merge(static::DEFAULTS, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
        });
    }

    public static function get(string $key, $default = null)
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('admin_settings');
    }

    public static function apiToken(): string
    {
        // Same fallback chain used by the production controller, so behaviour matches.
        return static::get('fingerspot_api_token') ?: env('FINGERSPOT_API_KEY', 'C613PAKIHDWXJK5D');
    }

    public static function workDays(): array
    {
        return array_map('intval', array_filter(explode(',', (string) static::get('work_days'))) ?: []);
    }
}
