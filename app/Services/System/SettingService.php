<?php

namespace App\Services\System;

use App\Models\School;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    private const CACHE_KEY = 'sms.system_settings.map';

    public function get(string $key, mixed $default = null): mixed
    {
        $map = $this->allMap();
        return $map[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function allMap(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $result = [];
            foreach (SystemSetting::all() as $setting) {
                $result[$setting->setting_key] = $setting->typedValue();
            }
            return $result;
        });
    }

    public function set(string $key, mixed $value, ?string $group = null, ?string $type = null): SystemSetting
    {
        $stored = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        $setting = SystemSetting::updateOrCreate(
            ['setting_key' => $key],
            array_filter([
                'group_name' => $group,
                'setting_value' => $stored,
                'value_type' => $type,
                'updated_by' => Auth::id(),
            ], fn ($v) => $v !== null)
        );

        Cache::forget(self::CACHE_KEY);
        return $setting;
    }

    public function school(): ?School
    {
        return Cache::remember('sms.school_profile', 300, fn () => School::with('campuses')->first());
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('sms.school_profile');
    }
}
