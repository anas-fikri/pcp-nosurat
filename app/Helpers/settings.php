<?php

use Illuminate\Support\Facades\Cache;

if (!function_exists('getAppSettings')) {
    /**
     * Get application settings.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function getAppSettings(?string $key = null, $default = null)
    {
        $settings = Cache::remember('app_settings', 3600, function () {
            $path = storage_path('app/settings.json');
            
            if (file_exists($path)) {
                return json_decode(file_get_contents($path), true) ?? getDefaultSettings();
            }
            
            return getDefaultSettings();
        });
        
        if ($key === null) {
            return $settings;
        }
        
        return $settings[$key] ?? $default;
    }
}

if (!function_exists('getDefaultSettings')) {
    /**
     * Get default application settings.
     *
     * @return array
     */
    function getDefaultSettings(): array
    {
        return [
            'app_name' => 'NoSurat',
            'logo' => null,
            'logo_dark' => null,
            'favicon' => null,
            'version' => '4.0',
        ];
    }
}

if (!function_exists('getLogoUrl')) {
    /**
     * Get logo URL.
     *
     * @param string $type 'logo', 'logo_dark', or 'favicon'
     * @return string|null
     */
    function getLogoUrl(string $type = 'logo'): ?string
    {
        $path = getAppSettings($type);
        
        if ($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }
        
        return null;
    }
}

if (!function_exists('clearAppSettingsCache')) {
    /**
     * Clear application settings cache.
     *
     * @return void
     */
    function clearAppSettingsCache(): void
    {
        Cache::forget('app_settings');
    }
}
