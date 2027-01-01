<?php

namespace App\Http\Controllers;

use App\Models\WebsiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WebsiteSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $setting = WebsiteSetting::firstOrCreate(['id' => 1]);

        return response()->json([
            'success' => true,
            'data' => $this->format($setting),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'x_url' => ['nullable', 'url', 'max:255'],
            'pinterest_url' => ['nullable', 'url', 'max:255'],
            'opening_days' => ['nullable', 'string', 'max:150'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i'],
            'is_open' => ['required', 'boolean'],
            'footer_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $setting = WebsiteSetting::firstOrCreate(['id' => 1]);
        unset($validated['logo']);

        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('website-settings', 'public');

            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }

            $validated['logo_path'] = $newPath;
        }

        $setting->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan website berhasil disimpan.',
            'data' => $this->format($setting->fresh()),
        ]);
    }

    private function format(WebsiteSetting $setting): array
    {
        return [
            ...$setting->toArray(),
            'logo_url' => $setting->logo_path
                ? Storage::disk('public')->url($setting->logo_path)
                : null,
        ];
    }
}
