<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Tim</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Staff</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main x-data="{ addOpen: @js($errors->any() && old('_staff_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 lg:col-span-3">
                <x-flash-messages />
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div><h2 class="text-xl font-bold text-gray-900">Daftar Staff</h2><p class="mt-1 text-sm text-gray-500">Kelola spesialisasi dan kapasitas harian staff.</p></div>
                    <button type="button" x-on:click="addOpen = true" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Staff</button>
                </div>

                <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <div class="overflow-x-auto"><table class="w-full min-w-[780px] divide-y divide-indigo-100 text-left text-sm">
                        <thead class="bg-indigo-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Staff</th><th class="px-5 py-3">Spesialisasi</th><th class="px-5 py-3">Jam efektif / hari</th><th class="px-5 py-3">Tugas aktif</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-indigo-50">
                            @forelse ($staff as $member)
                                @php($activeTaskCount = $member->assignedTasks()->whereIn('status', ['pending', 'in_progress'])->count())
                                @php($editingThisStaff = (string) old('_staff_id') === (string) $member->id)
                                <tr x-data="{ editOpen: @js($errors->any() && $editingThisStaff), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                    <td class="px-5 py-4"><p class="font-semibold text-slate-900">{{ $member->name }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $member->email }}</p></td>
                                    <td class="px-5 py-4 text-slate-700">{{ $member->category?->name ?? 'Belum ditentukan' }}</td>
                                    <td class="px-5 py-4 text-slate-700">{{ number_format((float) $member->daily_effective_hours, 2, ',', '.') }} jam</td>
                                    <td class="px-5 py-4 text-slate-700">{{ $activeTaskCount }}</td>
                                    <td class="px-5 py-4"><div class="flex justify-end gap-2 whitespace-nowrap">
                                        <button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Edit</button>
                                        <button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </div>

                                    <div x-cloak x-show="editOpen" x-transition.opacity x-on:click.self="editOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-staff-title-{{ $member->id }}">
                                        <section x-show="editOpen" x-transition class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                                            <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kelola Tim</p><h2 id="edit-staff-title-{{ $member->id }}" class="mt-1 text-lg font-bold text-slate-900">Edit Staff</h2></div><button type="button" x-on:click="editOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                                            <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">@csrf @method('PUT')
                                                <input type="hidden" name="_staff_id" value="{{ $member->id }}">
                                                <label class="text-sm font-medium text-slate-700">Nama<input name="name" value="{{ $editingThisStaff ? old('name', $member->name) : $member->name }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700">Email<input name="email" type="email" value="{{ $editingThisStaff ? old('email', $member->email) : $member->email }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700">Spesialisasi<select name="category_id" class="mt-1 w-full rounded-lg border-gray-300"><option value="">Belum ditentukan</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) ($editingThisStaff ? old('category_id', $member->category_id) : $member->category_id) === (int) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                                                <label class="text-sm font-medium text-slate-700">Jam efektif / hari<input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="{{ $editingThisStaff ? old('daily_effective_hours', $member->daily_effective_hours) : $member->daily_effective_hours }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">Kata sandi baru <span class="font-normal text-slate-400">(opsional)</span><input name="password" type="password" placeholder="Kosongkan jika tidak diubah" class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4 sm:col-span-2"><button type="button" x-on:click="editOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div>
                                            </form>
                                        </section>
                                    </div>

                                    <div x-cloak x-show="deleteOpen" x-transition.opacity x-on:click.self="deleteOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-staff-title-{{ $member->id }}">
                                        <section x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-staff-title-{{ $member->id }}" class="text-lg font-bold text-slate-900">Hapus Staff?</h2><p class="mt-2 text-sm leading-6 text-slate-600">Akun <strong>{{ $member->name }}</strong> akan dihapus. Tugas aktifnya akan kembali ke antrean Admin.</p><div class="mt-6 flex justify-end gap-3"><button type="button" x-on:click="deleteOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><form method="POST" action="{{ route('admin.staff.destroy', $member) }}">@csrf @method('DELETE')<button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button></form></div></section>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada Staff.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $staff->firstItem() ?? 0 }}–{{ $staff->lastItem() ?? 0 }} dari {{ $staff->total() }} staff</p>{{ $staff->links() }}</div>
                </section>

                <div x-cloak x-show="addOpen" x-transition.opacity x-on:click.self="addOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-staff-title">
                    <section x-show="addOpen" x-transition class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                        <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kelola Tim</p><h2 id="add-staff-title" class="mt-1 text-lg font-bold text-slate-900">Tambah Staff</h2></div><button type="button" x-on:click="addOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                        <form method="POST" action="{{ route('admin.staff.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">@csrf
                            <label class="text-sm font-medium text-slate-700">Nama<input name="name" value="{{ old('name') }}" required placeholder="Nama staff" class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Email<input name="email" type="email" value="{{ old('email') }}" required placeholder="Email" class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Kata sandi awal<input name="password" type="password" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Spesialisasi<select name="category_id" class="mt-1 w-full rounded-lg border-gray-300"><option value="">Pilih spesialisasi</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Jam efektif per hari<input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="{{ old('daily_effective_hours', 8) }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4 sm:col-span-2"><button type="button" x-on:click="addOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Staff</button></div>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
