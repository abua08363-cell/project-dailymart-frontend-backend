<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        $employees = Employee::latest()->paginate(10);

        return response()->json([
            'message' => 'Data karyawan berhasil diambil.',
            'data' => collect($employees->items())->map(fn ($employee) => [
                ...$employee->toArray(),
                'photo_url' => $employee->photo_path
                    ? Storage::disk('public')->url($employee->photo_path)
                    : null,
            ]),
            'meta' => [
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
                'total' => $employees->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')
                ->store('employee-photos', 'public');
        }

        unset($validated['photo']);

        $employee = Employee::create($validated);

        return response()->json([
            'message' => 'Karyawan berhasil ditambahkan.',
            'data' => $this->formatEmployee($employee),
        ], 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json([
            'data' => $this->formatEmployee($employee),
        ]);
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'position' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'photo' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            if ($employee->photo_path) {
                Storage::disk('public')->delete($employee->photo_path);
            }

            $validated['photo_path'] = $request->file('photo')
                ->store('employee-photos', 'public');
        }

        unset($validated['photo']);

        $employee->update($validated);

        return response()->json([
            'message' => 'Data karyawan berhasil diperbarui.',
            'data' => $this->formatEmployee($employee->fresh()),
        ]);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        if ($employee->photo_path) {
            Storage::disk('public')->delete($employee->photo_path);
        }

        $employee->delete();

        return response()->json([
            'message' => 'Data karyawan berhasil dihapus.',
        ]);
    }

    private function formatEmployee(Employee $employee): array
    {
        return [
            ...$employee->toArray(),
            'photo_url' => $employee->photo_path
                ? Storage::disk('public')->url($employee->photo_path)
                : null,
        ];
    }
}
