<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = PaymentSetting::firstOrCreate(
            ['id' => 1],
            [
                'qris_enabled' => true,
                'bank_transfer_enabled' => true,
                'bank_accounts' => [],
                'cod_enabled' => true,
            ]
        );

        return response()->json([
            'data' => $this->formatSettings($settings),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qris_enabled' => ['required', 'boolean'],
            'bank_transfer_enabled' => ['required', 'boolean'],
            'cod_enabled' => ['required', 'boolean'],
            'bank_accounts' => ['nullable', 'array'],
            'bank_accounts.*.bank' => ['required', 'in:BCA,BRI,BNI,Mandiri'],
            'bank_accounts.*.account_name' => ['required', 'string', 'max:100'],
            'bank_accounts.*.account_number' => ['required', 'string', 'max:40'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $settings = PaymentSetting::firstOrCreate(['id' => 1]);

        $data = [
            'qris_enabled' => $validated['qris_enabled'],
            'bank_transfer_enabled' => $validated['bank_transfer_enabled'],
            'cod_enabled' => $validated['cod_enabled'],
            'bank_accounts' => $validated['bank_accounts'] ?? [],
        ];

        if ($request->hasFile('qris_image')) {
            $path = $request->file('qris_image')
                ->store('payment-settings', 'public');

            if ($settings->qris_image_path) {
                Storage::disk('public')->delete($settings->qris_image_path);
            }

            $data['qris_image_path'] = $path;
        }

        $settings->update($data);

        return response()->json([
            'message' => 'Pengaturan pembayaran berhasil disimpan.',
            'data' => $this->formatSettings($settings->fresh()),
        ]);
    }

    private function formatSettings(PaymentSetting $settings): array
    {
        return [
            'qris_enabled' => $settings->qris_enabled,
            'qris_image_url' => $settings->qris_image_path
                ? Storage::disk('public')->url($settings->qris_image_path)
                : null,
            'bank_transfer_enabled' => $settings->bank_transfer_enabled,
            'bank_accounts' => $settings->bank_accounts ?? [],
            'cod_enabled' => $settings->cod_enabled,
        ];
    }
}
