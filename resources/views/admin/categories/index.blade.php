<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Data Layanan</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Kategori</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main x-data="{ addOpen: @js($errors->any() && old('_category_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 lg:col-span-3">
                <x-flash-messages />
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div><h2 class="text-xl font-bold text-gray-900">Daftar Kategori</h2><p class="mt-1 text-sm text-gray-500">Kelola kategori layanan dan spesialisasi yang tersedia.</p></div>
                    <button type="button" x-on:click="addOpen = true" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Kategori</button>
                </div>

                <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <div class="overflow-x-auto"><table class="w-full min-w-[700px] divide-y divide-indigo-100 text-left text-sm">
                        <thead class="bg-indigo-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-56 px-5 py-3">Nama kategori</th><th class="px-5 py-3">Deskripsi</th><th class="w-36 px-5 py-3 text-right">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-indigo-50">
                            @forelse ($categories as $category)
                                @php($editingThisCategory = (string) old('_category_id') === (string) $category->id)
                                <tr x-data="{ editOpen: @js($errors->any() && $editingThisCategory), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                    <td class="px-5 py-4 font-semibold text-slate-900">{{ $category->name }}</td>
                                    <td class="px-5 py-4 text-slate-600">{{ $category->description ?: '-' }}</td>
                                    <td class="px-5 py-4"><div class="flex justify-end gap-2 whitespace-nowrap">
                                        <button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Edit</button>
                                        <button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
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
                                <tr><td colspan="3" class="px-5 py-12 text-center text-slate-500">Belum ada kategori.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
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
