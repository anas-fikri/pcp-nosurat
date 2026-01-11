<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Display settings page.
     */
    public function index()
    {
        $settings = $this->getSettings();
        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Show logo settings form.
     */
    public function logo()
    {
        $settings = $this->getSettings();
        return view('admin.settings.logo', compact('settings'));
    }

    /**
     * Update logo.
     */
    public function updateLogo(Request $request)
    {
        $request->validate([
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:2048',
            'logo_dark' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:2048',
            'favicon' => 'nullable|image|mimes:png,ico|max:512',
            'app_name' => 'required|string|max:100',
        ]);

        $settings = $this->getSettings();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if (!empty($settings['logo']) && Storage::disk('public')->exists($settings['logo'])) {
                Storage::disk('public')->delete($settings['logo']);
            }
            
            $logoPath = $request->file('logo')->store('logos', 'public');
            $settings['logo'] = $logoPath;
        }

        // Handle dark logo upload
        if ($request->hasFile('logo_dark')) {
            if (!empty($settings['logo_dark']) && Storage::disk('public')->exists($settings['logo_dark'])) {
                Storage::disk('public')->delete($settings['logo_dark']);
            }
            
            $logoDarkPath = $request->file('logo_dark')->store('logos', 'public');
            $settings['logo_dark'] = $logoDarkPath;
        }

        // Handle favicon upload
        if ($request->hasFile('favicon')) {
            if (!empty($settings['favicon']) && Storage::disk('public')->exists($settings['favicon'])) {
                Storage::disk('public')->delete($settings['favicon']);
            }
            
            $faviconPath = $request->file('favicon')->store('logos', 'public');
            $settings['favicon'] = $faviconPath;
        }

        // Update app name
        $settings['app_name'] = $request->app_name;

        // Save settings
        $this->saveSettings($settings);

        return redirect()->route('admin.settings.logo')
            ->with('success', 'Logo berhasil diperbarui!');
    }

    /**
     * Remove logo.
     */
    public function removeLogo(Request $request)
    {
        $type = $request->input('type', 'logo');
        $settings = $this->getSettings();

        if (!empty($settings[$type]) && Storage::disk('public')->exists($settings[$type])) {
            Storage::disk('public')->delete($settings[$type]);
        }

        $settings[$type] = null;
        $this->saveSettings($settings);

        return redirect()->route('admin.settings.logo')
            ->with('success', 'Logo berhasil dihapus!');
    }

    /**
     * Get settings from file.
     */
    private function getSettings(): array
    {
        $path = storage_path('app/settings.json');
        
        if (file_exists($path)) {
            return json_decode(file_get_contents($path), true) ?? $this->getDefaultSettings();
        }

        return $this->getDefaultSettings();
    }

    /**
     * Save settings to file.
     */
    private function saveSettings(array $settings): void
    {
        $path = storage_path('app/settings.json');
        file_put_contents($path, json_encode($settings, JSON_PRETTY_PRINT));
        
        // Clear settings cache
        clearAppSettingsCache();
    }

    /**
     * Get default settings.
     */
    private function getDefaultSettings(): array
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
