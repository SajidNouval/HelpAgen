<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Dokumen</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Input Modul</h1></div></x-slot>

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
                        <a href="{{ route('customer.form') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 hover:text-slate-950">Form</a>
                        <a href="{{ route('module-documents.index') }}" aria-current="page" class="text-sm font-semibold uppercase tracking-wide text-sky-700">Input Modul</a>
                    </nav>
                </aside>
            @endif

            <main class="min-w-0 space-y-6 lg:col-span-3">
                <form method="POST" action="{{ route('module-documents.store') }}" enctype="multipart/form-data" class="grid gap-4 rounded-2xl border border-sky-100 bg-white p-5 shadow-sm sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf
                    <label class="text-sm font-medium text-slate-700">Nama modul<input name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300"></label>
                    <label class="text-sm font-medium text-slate-700">File modul (PDF, maks. 20 MB)<input type="file" name="file" accept="application/pdf,.pdf" required class="mt-1 block w-full rounded-xl border border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-2"></label>
                    <button class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Unggah Modul</button>
                    @error('title')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('file')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </form>

                <section class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-sky-100 px-5 py-4"><h2 class="font-bold text-slate-900">Daftar Modul PDF</h2><span class="text-sm text-slate-500">{{ $documents->total() }} modul</span></div>
                    <div class="overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm">
                        <thead class="bg-sky-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Nama modul</th>@if (auth()->user()->role === 'admin')<th class="px-5 py-3">Pengunggah</th>@endif<th class="px-5 py-3">File</th><th class="px-5 py-3">Tanggal input</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($documents as $document)
                                <tr>
                                    <td class="px-5 py-4 font-medium text-slate-800">{{ $document->title }}</td>
                                    @if (auth()->user()->role === 'admin')<td class="px-5 py-4 text-slate-600">{{ $document->uploader->name }} <span class="text-xs">({{ ucfirst($document->uploader->role) }})</span></td>@endif
                                    <td class="max-w-56 truncate px-5 py-4 text-slate-600" title="{{ $document->original_name }}">{{ $document->original_name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $document->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-4"><div class="flex justify-end gap-3 whitespace-nowrap">
                                        <a href="{{ route('module-documents.show', $document) }}" target="_blank" rel="noopener" class="font-semibold text-sky-700 hover:underline">Lihat</a>
                                        @if (auth()->user()->role === 'admin' || (int) auth()->id() === (int) $document->user_id)
                                            <a href="{{ route('module-documents.edit', $document) }}" class="font-semibold text-indigo-700 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('module-documents.destroy', $document) }}" onsubmit="return confirm('Hapus modul ini?')">@csrf @method('DELETE')<button class="font-semibold text-rose-600 hover:underline">Hapus</button></form>
                                        @endif
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ auth()->user()->role === 'admin' ? 5 : 4 }}" class="px-5 py-12 text-center text-slate-500">Belum ada modul PDF yang diunggah.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                    @if ($documents->hasPages())<div class="border-t border-sky-100 px-5 py-4">{{ $documents->links() }}</div>@endif
                </section>
            </main>
        </div>
    </div>
</x-app-layout>
