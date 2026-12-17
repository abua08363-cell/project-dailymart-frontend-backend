<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->whereIn('role', ['admin', 'owner'])
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'owner'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['profile_photo_path'] = $request->file('photo')
                ->store('admin-profiles', 'public');
        }

        unset($validated['photo']);

        $user = User::create($validated);

        return response()->json([
            'message' => 'Akun berhasil ditambahkan.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless(in_array($user->role, ['admin', 'owner'], true), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'owner'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $currentUser = $request->user();

        if ($currentUser->id === $user->id && $validated['role'] !== 'owner') {
            return response()->json([
                'message' => 'Anda tidak dapat mengubah role akun sendiri.',
            ], 422);
        }

        if (
            $user->role === 'owner'
            && $validated['role'] !== 'owner'
            && User::where('role', 'owner')->count() <= 1
        ) {
            return response()->json([
                'message' => 'Minimal harus ada satu akun owner.',
            ], 422);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        unset($validated['photo']);

        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('admin-profiles', 'public');

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $validated['profile_photo_path'] = $newPhoto;
        }

        $user->update($validated);
        $user->refresh();

        return response()->json([
            'message' => 'Akun berhasil diperbarui.',
            'data' => new UserResource($user),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless(in_array($user->role, ['admin', 'owner'], true), 404);

        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 422);
        }

        if ($user->role === 'owner' && User::where('role', 'owner')->count() <= 1) {
            return response()->json([
                'message' => 'Owner terakhir tidak dapat dihapus.',
            ], 422);
        }

        $user->tokens()->delete();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->delete();

        return response()->json([
            'message' => 'Akun berhasil dihapus.',
        ]);
    }
}
