<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\WorkHourCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');

        return view('admin.staff.index', [
            'staff' => User::query()
                ->where('role', 'staff')
                ->with('categories')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')))
                ->when($categoryId !== null && $categoryId !== '', fn ($query) => $query->whereHas('categories', fn ($categories) => $categories->where('categories.id', $categoryId)))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => ['search' => $search, 'category_id' => $categoryId],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'daily_effective_hours' => ['required', 'numeric', 'gt:0', 'lte:24'],
        ], $this->messages());

        $staff = User::create([
            ...collect($validated)->except('category_ids')->all(),
            'role' => 'staff',
            'category_id' => $validated['category_ids'][0] ?? null,
            'password' => Hash::make($validated['password']),
        ]);
        $staff->categories()->sync($validated['category_ids'] ?? []);

        return back()->with('success', 'Staff berhasil ditambahkan.');
    }

    public function update(Request $request, User $staff, WorkHourCalculator $calculator): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'daily_effective_hours' => ['required', 'numeric', 'gt:0', 'lte:24'],
        ], $this->messages());

        if (! empty($validated['password'])) {
            $staff->password = Hash::make($validated['password']);
        }

        $categoryIds = $validated['category_ids'] ?? [];
        unset($validated['password'], $validated['category_ids']);
        $staff->fill([...$validated, 'category_id' => $categoryIds[0] ?? null, 'role' => 'staff'])->save();
        $staff->categories()->sync($categoryIds);
        $calculator->rescheduleStaffQueue($staff->fresh());

        return back()->with('success', 'Data staff berhasil diperbarui.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);

        DB::transaction(function () use ($staff): void {
            $lockedStaff = User::query()->whereKey($staff->id)->lockForUpdate()->firstOrFail();

            $lockedStaff->assignedTasks()
                ->where('status', '!=', Task::STATUS_COMPLETED)
                ->lockForUpdate()
                ->get()
                ->each(function ($task): void {
                    $task->forceFill([
                        'staff_id' => null,
                        'status' => Task::STATUS_PENDING,
                        'remaining_hours' => $task->estimated_hours,
                        'actual_hours' => null,
                        'start_date' => null,
                        'estimated_end_date' => null,
                    ])->save();
                });

            $lockedStaff->delete();
        });

        return back()->with('success', 'Staff berhasil dihapus. Semua tugas yang belum selesai kembali ke antrean pending dan akan dijadwalkan ulang saat ditugaskan.');
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Nama staff wajib diisi.',
            'email.required' => 'Email staff wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'category_ids.array' => 'Pilihan kategori tidak valid.',
            'category_ids.*.exists' => 'Kategori spesialisasi tidak tersedia.',
            'daily_effective_hours.required' => 'Jam kerja efektif harian wajib diisi.',
            'daily_effective_hours.gt' => 'Jam kerja efektif harus lebih dari 0.',
            'daily_effective_hours.lte' => 'Jam kerja efektif maksimal 24 jam.',
        ];
    }
}
