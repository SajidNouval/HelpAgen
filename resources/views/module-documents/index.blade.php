<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Dokumen</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Input Modul</h1></div></x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @if (auth()->user()->role === 'admin')
                @include('admin.partials.sidebar')
            @elseif (auth()->user()->role === 'staff')
                @include('staff.partials.sidebar')
            @else
                <aside class="border-b border-slate-200 pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6">
                    <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
                    <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu customer">
                        <a href="{{ route('customer.dashboard') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 hover:text-slate-950">Dashboard</a>
                        <a href="{{ route('customer.form') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 hover:text-slate-950">Layanan Pengembangan Aplikasi</a>
                        <a href="{{ route('module-documents.index') }}" aria-current="page" class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Input Modul</a>
                    </nav>
                </aside>
            @endif

            <main x-data="{ addOpen: @js($errors->any() && old('_document_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 lg:col-span-3">
                <div class="mb-4 flex items-center justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">Daftar Modul</h2><span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $documents->total() }} modul</span></div>
                <div class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                    <form method="GET" action="{{ route('module-documents.index') }}" class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-end">
                        <label class="w-full sm:w-64"><input type="search" name="q" aria-label="Cari modul" value="{{ $search }}" placeholder="Nama modul atau file..." class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                        <button type="submit" class="rounded-lg border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Cari</button>
                    </form>
                    <button type="button" x-on:click="addOpen = true" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Modul</button>
                </div>

                <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <div class="overflow-x-auto"><table class="w-full min-w-0 table-fixed divide-y divide-indigo-100 text-left text-xs sm:text-sm">
                        <thead class="bg-indigo-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="{{ auth()->user()->role === 'admin' ? 'w-[23%]' : 'w-[28%]' }} px-2 py-3 sm:px-4">Nama Modul</th>@if (auth()->user()->role === 'admin')<th class="w-[18%] px-1 py-3 sm:px-3">Pengunggah</th>@endif<th class="{{ auth()->user()->role === 'admin' ? 'w-[23%]' : 'w-[34%]' }} px-1 py-3 sm:px-3">File PDF</th><th class="{{ auth()->user()->role === 'admin' ? 'w-[14%]' : 'w-[16%]' }} px-1 py-3 sm:px-3">Tanggal</th><th class="w-[22%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-indigo-50">
                            @foreach ($documents as $document)
                                @php($editingThisDocument = (string) old('_document_id') === (string) $document->id)
                                <tr x-data="{ editOpen: @js($errors->any() && $editingThisDocument), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                    <td class="break-words px-2 py-3 font-semibold text-slate-900 sm:px-4 sm:py-4">{{ $document->title }}</td>
                                    @if (auth()->user()->role === 'admin')<td class="break-words px-1 py-3 text-[10px] text-slate-600 sm:px-3 sm:py-4 sm:text-sm">{{ $document->uploader->name }}<span class="block text-[9px] text-slate-400 sm:text-xs">{{ ucfirst($document->uploader->role) }}</span></td>@endif
                                    <td class="break-words px-1 py-3 text-[10px] text-slate-600 sm:px-3 sm:py-4 sm:text-sm" title="{{ $document->original_name }}">{{ $document->original_name }}</td>
                                    <td class="break-words px-1 py-3 text-[9px] text-slate-600 sm:px-3 sm:py-4 sm:text-xs">{{ $document->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                    <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap justify-end gap-1">
                                        <a href="{{ route('module-documents.show', $document) }}" target="_blank" rel="noopener" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Lihat</a>
                                        @if (auth()->user()->role === 'admin' || (int) auth()->id() === (int) $document->user_id)
                                            <button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Edit</button>
                                            <button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-1.5 py-1.5 text-[9px] font-semibold text-rose-700 hover:bg-rose-50 sm:px-3 sm:py-2 sm:text-xs">Hapus</button>
                                        @endif
                                    </div>

                                    @if (auth()->user()->role === 'admin' || (int) auth()->id() === (int) $document->user_id)
                                        <div x-cloak x-show="editOpen" x-transition.opacity x-on:click.self="editOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-module-title-{{ $document->id }}">
                                            <section x-show="editOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
                                                <header class="border-b border-indigo-100 p-5 sm:p-6"><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Dokumen</p><h2 id="edit-module-title-{{ $document->id }}" class="mt-1 text-lg font-bold text-slate-900">Edit / Ganti Modul</h2></header>
                                                <form method="POST" action="{{ route('module-documents.update', $document) }}" enctype="multipart/form-data" class="grid gap-4 p-5 sm:p-6">@csrf @method('PUT')<input type="hidden" name="_document_id" value="{{ $document->id }}">
                                                    <label class="text-sm font-medium text-slate-700">Nama modul<input name="title" value="{{ $editingThisDocument ? old('title', $document->title) : $document->title }}" required maxlength="255" class="mt-1 w-full rounded-lg border-gray-300">
                                                        @if ($editingThisDocument && $errors->has('title'))<span class="mt-1 block text-sm text-rose-600">{{ $errors->first('title') }}</span>@endif
                                                    </label>
                                                    <p class="text-sm text-slate-600">File saat ini: <a href="{{ route('module-documents.show', $document) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 hover:underline">{{ $document->original_name }}</a></p>
                                                    <label class="text-sm font-medium text-slate-700">Ganti file PDF (opsional, maksimal 20 MB)<input type="file" name="file" accept="application/pdf,.pdf" class="mt-1 block w-full rounded-lg border border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2">
                                                        @if ($editingThisDocument && $errors->has('file'))<span class="mt-1 block text-sm text-rose-600">{{ $errors->first('file') }}</span>@endif
                                                    </label>
                                                    <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="editOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div>
                                                </form>
                                            </section>
                                        </div>
                                        <div x-cloak x-show="deleteOpen" x-transition.opacity x-on:click.self="deleteOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-module-title-{{ $document->id }}">
                                            <section x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-module-title-{{ $document->id }}" class="text-lg font-bold text-slate-900">Hapus Modul?</h2><p class="mt-2 text-sm leading-6 text-slate-600">Modul <strong>{{ $document->title }}</strong> beserta file PDF-nya akan dihapus.</p><div class="mt-6 flex justify-end gap-3"><button type="button" x-on:click="deleteOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><form method="POST" action="{{ route('module-documents.destroy', $document) }}">@csrf @method('DELETE')<button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button></form></div></section>
                                        </div>
                                    @endif
                                    </td>
                                </tr>
                            @endforeach
                            @if ($documents->isEmpty())
                                <tr><td colspan="{{ auth()->user()->role === 'admin' ? 5 : 4 }}" class="px-5 py-12 text-center text-slate-500">Belum ada modul yang sesuai pencarian.</td></tr>
                            @endif
                        </tbody>
                    </table></div>
                    <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $documents->firstItem() ?? 0 }}–{{ $documents->lastItem() ?? 0 }} dari {{ $documents->total() }} modul</p>{{ $documents->links() }}</div>
                </section>

                <div x-cloak x-show="addOpen" x-transition.opacity x-on:click.self="addOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-module-title">
                    <section x-show="addOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
                        <header class="border-b border-indigo-100 p-5 sm:p-6"><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Dokumen</p><h2 id="add-module-title" class="mt-1 text-lg font-bold text-slate-900">Tambah Modul PDF</h2></header>
                        <form method="POST" action="{{ route('module-documents.store') }}" enctype="multipart/form-data" class="grid gap-4 p-5 sm:p-6">@csrf
                            <label class="text-sm font-medium text-slate-700">Nama modul<input name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Masukkan nama modul" class="mt-1 w-full rounded-lg border-gray-300">
                                @if (old('_document_id') === null && $errors->has('title'))<span class="mt-1 block text-sm text-rose-600">{{ $errors->first('title') }}</span>@endif
                            </label>
                            <label class="text-sm font-medium text-slate-700">File modul (PDF, maksimal 20 MB)<input type="file" name="file" accept="application/pdf,.pdf" required class="mt-1 block w-full rounded-lg border border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2">
                                @if (old('_document_id') === null && $errors->has('file'))<span class="mt-1 block text-sm text-rose-600">{{ $errors->first('file') }}</span>@endif
                            </label>
                            <div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="addOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Modul</button></div>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
