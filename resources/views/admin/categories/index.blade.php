<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Data Layanan</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Kategori</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main x-data="{ addOpen: @js($errors->any() && old('_category_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 lg:col-span-3">
                <x-flash-messages />
                <div class="mb-4 flex items-center justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">Daftar Kategori</h2><span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $categories->total() }} kategori</span></div>
                <div class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                    <form method="GET" action="{{ route('admin.categories.index') }}" class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-end" x-data="{ searchTimer: null }">
                        <label class="w-full sm:w-64"><input type="search" name="q" aria-label="Cari kategori" value="{{ $filters['search'] }}" placeholder="Nama atau deskripsi kategori..." x-on:input="clearTimeout(searchTimer); searchTimer = setTimeout(() => $el.form.requestSubmit(), 400)" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                    </form>
                    <button type="button" x-on:click="addOpen = true" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Kategori</button>
                </div>

                <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <table class="w-full min-w-0 table-fixed divide-y divide-indigo-100 text-left text-xs sm:text-sm">
                        <thead class="bg-indigo-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[27%] px-2 py-3 sm:px-4">Nama kategori</th><th class="w-[53%] px-1 py-3 sm:px-3">Deskripsi</th><th class="w-[20%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-indigo-50">
                            @forelse ($categories as $category)
                                @php($editingThisCategory = (string) old('_category_id') === (string) $category->id)
                                <tr x-data="{ editOpen: @js($errors->any() && $editingThisCategory), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                    <td class="truncate px-2 py-3 font-semibold text-slate-900 sm:px-4 sm:py-4">{{ $category->name }}</td>
                                    <td class="break-words px-1 py-3 text-[10px] text-slate-600 sm:px-3 sm:py-4 sm:text-sm">{{ $category->description ?: '-' }}</td>
                                    <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap justify-end gap-1">
                                        <button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Edit</button>
                                        <button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-1.5 py-1.5 text-[9px] font-semibold text-rose-700 hover:bg-rose-50 sm:px-3 sm:py-2 sm:text-xs">Hapus</button>
                                    </div>

                                    <div x-cloak x-show="editOpen" x-transition.opacity x-on:click.self="editOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-category-title-{{ $category->id }}">
                                        <section x-show="editOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
                                            <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Data Layanan</p><h2 id="edit-category-title-{{ $category->id }}" class="mt-1 text-lg font-bold text-slate-900">Edit Kategori</h2></div><button type="button" x-on:click="editOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                                            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-4 p-5 sm:p-6">@csrf @method('PUT')
                                                <input type="hidden" name="_category_id" value="{{ $category->id }}">
                                                <label class="text-sm font-medium text-slate-700">Nama kategori<input name="name" value="{{ $editingThisCategory ? old('name', $category->name) : $category->name }}" required maxlength="100" class="mt-1 w-full rounded-lg border-gray-300"></label>
                                                <label class="text-sm font-medium text-slate-700">Deskripsi<textarea name="description" rows="3" maxlength="2000" class="mt-1 w-full rounded-lg border-gray-300">{{ $editingThisCategory ? old('description', $category->description) : $category->description }}</textarea></label>
                                                <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="editOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div>
                                            </form>
                                        </section>
                                    </div>

                                    <div x-cloak x-show="deleteOpen" x-transition.opacity x-on:click.self="deleteOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-category-title-{{ $category->id }}">
                                        <section x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-category-title-{{ $category->id }}" class="text-lg font-bold text-slate-900">Hapus Kategori?</h2><p class="mt-2 text-sm leading-6 text-slate-600">Kategori <strong>{{ $category->name }}</strong> akan dihapus jika belum digunakan staff, proyek, atau tugas.</p><div class="mt-6 flex justify-end gap-3"><button type="button" x-on:click="deleteOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><form method="POST" action="{{ route('admin.categories.destroy', $category) }}">@csrf @method('DELETE')<button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button></form></div></section>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-12 text-center text-slate-500">Belum ada kategori yang sesuai pencarian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }} dari {{ $categories->total() }} kategori</p>{{ $categories->links() }}</div>
                </section>

                <div x-cloak x-show="addOpen" x-transition.opacity x-on:click.self="addOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-category-title">
                    <section x-show="addOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
                        <header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Data Layanan</p><h2 id="add-category-title" class="mt-1 text-lg font-bold text-slate-900">Tambah Kategori</h2></div><button type="button" x-on:click="addOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                        <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-4 p-5 sm:p-6">@csrf
                            <label class="text-sm font-medium text-slate-700">Nama kategori<input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Contoh: WiFi" class="mt-1 w-full rounded-lg border-gray-300"></label>
                            <label class="text-sm font-medium text-slate-700">Deskripsi<textarea name="description" rows="3" maxlength="2000" placeholder="Deskripsi layanan" class="mt-1 w-full rounded-lg border-gray-300">{{ old('description') }}</textarea></label>
                            <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="addOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Kategori</button></div>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
