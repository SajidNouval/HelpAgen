<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Input Modul</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Edit / Ganti Modul</h1></div></x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @if (auth()->user()->role === 'admin')
                @include('admin.partials.sidebar')
            @elseif (auth()->user()->role === 'staff')
                @include('staff.partials.sidebar')
            @else
                <aside class="border-b border-slate-200 pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6"><h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2><nav class="mt-4 flex flex-col items-start gap-4"><a href="{{ route('customer.dashboard') }}" class="text-sm font-semibold text-slate-500">Dashboard</a><a href="{{ route('customer.form') }}" class="text-sm font-semibold text-slate-500">Form</a><a href="{{ route('module-documents.index') }}" class="text-sm font-semibold text-sky-700">Input Modul</a></nav></aside>
            @endif
            <main class="min-w-0 lg:col-span-3">
                <x-flash-messages />
                <form method="POST" action="{{ route('module-documents.update', $moduleDocument) }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-sky-100 bg-white p-5 shadow-sm sm:p-7">
                    @csrf @method('PUT')
                    <label class="block text-sm font-medium text-slate-700">Nama modul<input name="title" value="{{ old('title', $moduleDocument->title) }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300">@error('title')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror</label>
                    <p class="text-sm text-slate-600">File saat ini: <a href="{{ route('module-documents.show', $moduleDocument) }}" target="_blank" rel="noopener" class="font-semibold text-sky-700 hover:underline">{{ $moduleDocument->original_name }}</a></p>
                    <label class="block text-sm font-medium text-slate-700">Ganti file PDF (opsional, maksimal 20 MB)<input type="file" name="file" accept="application/pdf,.pdf" class="mt-1 block w-full rounded-xl border border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-2">@error('file')<span class="mt-1 block text-rose-600">{{ $message }}</span>@enderror</label>
                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5"><a href="{{ route('module-documents.index') }}" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</a><button class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div>
                </form>
            </main>
        </div>
    </div>
</x-app-layout>
