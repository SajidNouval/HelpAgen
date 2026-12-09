<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Tim</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Staff</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main x-data="{ addOpen: @js($errors->any() && old('_staff_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 lg:col-span-3">
                <x-flash-messages />
                <div class="mb-4 flex items-center justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">Daftar Staff</h2><span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $staff->total() }} staff</span></div>
                <div class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                    <form method="GET" action="{{ route('admin.staff.index') }}" class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-end">
                        <label class="w-full sm:w-64"><input type="search" name="q" aria-label="Cari staff" value="{{ $filters['search'] }}" placeholder="Nama atau email..." class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                        <label class="w-full sm:w-44"><select name="category_id" aria-label="Kategori" x-on:change="$el.form.requestSubmit()" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                        <button type="submit" class="rounded-lg border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Cari</button>
                    </form>
                    <button type="button" x-on:click="addOpen = true" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Staff</button>
                </div>

                <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <table class="w-full min-w-0 table-fixed divide-y divide-indigo-100 text-left text-xs sm:text-sm">
                        <thead class="bg-indigo-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[28%] px-2 py-3 sm:px-4">Staff</th><th class="w-[22%] px-1 py-3 sm:px-3">Kategori</th><th class="w-[20%] px-1 py-3 sm:px-3">Jam efektif / hari</th><th class="w-[14%] px-1 py-3 sm:px-3">Tugas aktif</th><th class="w-[16%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-indigo-50">
                            @forelse ($staff as $member)
                                @php($activeTaskCount = $member->assignedTasks()->whereIn('status', ['pending', 'in_progress'])->count())
                                @php($editingThisStaff = (string) old('_staff_id') === (string) $member->id)
                                <tr x-data="{ editOpen: @js($errors->any() && $editingThisStaff), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                    <td class="px-2 py-3 sm:px-4 sm:py-4"><p class="truncate font-semibold text-slate-900">{{ $member->name }}</p><p class="mt-0.5 truncate text-[9px] text-slate-500 sm:text-xs">{{ $member->email }}</p></td>
                                    <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap gap-1">@forelse ($member->categories as $category)<span class="rounded-full bg-indigo-50 px-2 py-1 text-[9px] font-medium text-indigo-700 sm:text-xs">{{ $category->name }}</span>@empty<span class="text-[10px] text-slate-500 sm:text-sm">Belum ditentukan</span>@endforelse</div></td>
                                    <td class="px-1 py-3 text-[10px] text-slate-700 sm:px-3 sm:text-sm">{{ number_format((float) $member->daily_effective_hours, 2, ',', '.') }} jam</td>
                                    <td class="px-1 py-3 text-[10px] text-slate-700 sm:px-3 sm:text-sm">{{ $activeTaskCount }}</td>
                                    <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap justify-end gap-1">
                                        <button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Edit</button>
                                        <button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-1.5 py-1.5 text-[9px] font-semibold text-rose-700 hover:bg-rose-50 sm:px-3 sm:py-2 sm:text-xs">Hapus</button>
                                    </div>

                                    <div x-cloak x-show="editOpen" x-transition.opacity x-on:click.self="editOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-staff-title-{{ $member->id }}">
                                        <section x-show="editOpen" x-transition class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                                            <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kelola Tim</p><h2 id="edit-staff-title-{{ $member->id }}" class="mt-1 text-lg font-bold text-slate-900">Edit Staff</h2></div></header>
                                            <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">@csrf @method('PUT')
                                                <input type="hidden" name="_staff_id" value="{{ $member->id }}">
                                                @php($selectedCategoryIds = (array) ($editingThisStaff ? old('category_ids', $member->categories->modelKeys()) : $member->categories->modelKeys()))
                                                <label class="text-sm font-medium text-slate-700">Nama<input name="name" value="{{ $editingThisStaff ? old('name', $member->name) : $member->name }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700">Email<input name="email" type="email" value="{{ $editingThisStaff ? old('email', $member->email) : $member->email }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <fieldset class="sm:col-span-2"><legend class="mb-1 text-sm font-medium text-slate-700">Kategori staff</legend><details class="group rounded-lg border border-gray-300 bg-white"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700"><span>Pilih kategori yang dapat ditangani</span><span class="text-xs text-slate-400 transition-transform group-open:rotate-180">▼</span></summary><div class="grid gap-1 border-t border-slate-100 p-2 sm:grid-cols-2">@foreach ($categories as $category)<label class="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-indigo-50"><input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array((int) $category->id, array_map('intval', $selectedCategoryIds), true)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"><span>{{ $category->name }}</span></label>@endforeach</div></details><p class="mt-1 text-xs text-slate-500">Anda dapat memilih lebih dari satu kategori.</p></fieldset>
                                                <label class="text-sm font-medium text-slate-700">Jam efektif / hari<input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="{{ $editingThisStaff ? old('daily_effective_hours', $member->daily_effective_hours) : $member->daily_effective_hours }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">Kata sandi baru <span class="font-normal text-slate-400">(opsional)</span><input name="password" type="password" placeholder="Kosongkan jika tidak diubah" class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4 sm:col-span-2"><button type="button" x-on:click="editOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div>
                                            </form>
                                        </section>
                                    </div>

                                    <div x-cloak x-show="deleteOpen" x-transition.opacity x-on:click.self="deleteOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-staff-title-{{ $member->id }}">
                                        <section x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-staff-title-{{ $member->id }}" class="text-lg font-bold text-slate-900">Hapus Staff?</h2><p class="mt-2 text-sm leading-6 text-slate-600">Akun <strong>{{ $member->name }}</strong> akan dihapus. Semua tugas yang belum selesai kembali menjadi pending, lalu tanggal estimasinya dihitung ulang saat Admin menugaskan staff baru. Riwayat jam kerja tetap disimpan.</p><div class="mt-6 flex justify-end gap-3"><button type="button" x-on:click="deleteOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><form method="POST" action="{{ route('admin.staff.destroy', $member) }}">@csrf @method('DELETE')<button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button></form></div></section>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada Staff yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $staff->firstItem() ?? 0 }}–{{ $staff->lastItem() ?? 0 }} dari {{ $staff->total() }} staff</p>{{ $staff->links() }}</div>
                </section>

                <div x-cloak x-show="addOpen" x-transition.opacity x-on:click.self="addOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-staff-title">
                    <section x-show="addOpen" x-transition class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                        <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kelola Tim</p><h2 id="add-staff-title" class="mt-1 text-lg font-bold text-slate-900">Tambah Staff</h2></div></header>
                        <form method="POST" action="{{ route('admin.staff.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">@csrf
                            <label class="text-sm font-medium text-slate-700">Nama<input name="name" value="{{ old('name') }}" required placeholder="Nama staff" class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Email<input name="email" type="email" value="{{ old('email') }}" required placeholder="Email" class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Kata sandi awal<input name="password" type="password" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <fieldset class="sm:col-span-2"><legend class="mb-1 text-sm font-medium text-slate-700">Kategori staff</legend><details class="group rounded-lg border border-gray-300 bg-white"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700"><span>Pilih kategori yang dapat ditangani</span><span class="text-xs text-slate-400 transition-transform group-open:rotate-180">▼</span></summary><div class="grid gap-1 border-t border-slate-100 p-2 sm:grid-cols-2">@foreach ($categories as $category)<label class="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-indigo-50"><input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array((int) $category->id, array_map('intval', (array) old('category_ids', [])), true)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"><span>{{ $category->name }}</span></label>@endforeach</div></details><p class="mt-1 text-xs text-slate-500">Anda dapat memilih lebih dari satu kategori.</p></fieldset>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Jam efektif per hari<input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="{{ old('daily_effective_hours', 8) }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4 sm:col-span-2"><button type="button" x-on:click="addOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Staff</button></div>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
