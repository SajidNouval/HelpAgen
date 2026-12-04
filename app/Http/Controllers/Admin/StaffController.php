<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->with('category')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')))
                ->when($categoryId !== null && $categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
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
            'category_id' => ['nullable', 'exists:categories,id'],
            'daily_effective_hours' => ['required', 'numeric', 'gt:0', 'lte:24'],
        ], $this->messages());

        User::create([
            ...$validated,
            'role' => 'staff',
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Staff berhasil ditambahkan.');
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'daily_effective_hours' => ['required', 'numeric', 'gt:0', 'lte:24'],
        ], $this->messages());

        if (! empty($validated['password'])) {
            $staff->password = Hash::make($validated['password']);
        }

        unset($validated['password']);
        $staff->fill([...$validated, 'role' => 'staff'])->save();

        return back()->with('success', 'Data staff berhasil diperbarui.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);
        $staff->delete();

        return back()->with('success', 'Staff berhasil dihapus. Tugas aktifnya kembali ke antrean admin.');
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Nama staff wajib diisi.',
            'email.required' => 'Email staff wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'category_id.exists' => 'Kategori spesialisasi tidak tersedia.',
            'daily_effective_hours.required' => 'Jam kerja efektif harian wajib diisi.',
            'daily_effective_hours.gt' => 'Jam kerja efektif harus lebih dari 0.',
            'daily_effective_hours.lte' => 'Jam kerja efektif maksimal 24 jam.',
        ];
    }
}
