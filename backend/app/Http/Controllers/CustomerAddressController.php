<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAddressController extends Controller
{
    private function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\\-\\s]{8,20}$/'],
            'address' => ['required', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json(['data' => $addresses]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());

        $address = DB::transaction(function () use ($request, $validated) {
            $relation = $request->user()->addresses();
            $isFirst = ! $relation->exists();
            $makeDefault = $isFirst || ($validated['is_default'] ?? false);

            if ($makeDefault) {
                $relation->update(['is_default' => false]);
            }

            $validated['is_default'] = $makeDefault;

            return $relation->create($validated);
        });

        return response()->json([
            'message' => 'Alamat berhasil ditambahkan.',
            'data' => $address,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate($this->rules());
        $address = $request->user()->addresses()->findOrFail($id);

        DB::transaction(function () use ($request, $validated, $address) {
            $makeDefault = $validated['is_default'] ?? $address->is_default;

            if ($makeDefault) {
                $request->user()->addresses()
                    ->whereKeyNot($address->id)
                    ->update(['is_default' => false]);
            }

            $validated['is_default'] = $makeDefault;
            $address->update($validated);
        });

        return response()->json([
            'message' => 'Alamat berhasil diperbarui.',
            'data' => $address->fresh(),
        ]);
    }

    public function makeDefault(Request $request, int $id): JsonResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return response()->json([
            'message' => 'Alamat utama berhasil diubah.',
            'data' => $address->fresh(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($request, $address, $wasDefault) {
            $address->delete();

            if ($wasDefault) {
                $next = $request->user()->addresses()
                    ->oldest('id')
                    ->first();

                if ($next) {
                    $next->update(['is_default' => true]);
                }
            }
        });

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }
}
