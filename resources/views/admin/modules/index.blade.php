<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Pengaturan</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Modul</h1></div></x-slot>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"><x-flash-messages />
        <div class="grid gap-6 lg:grid-cols-4"><div>@include('admin.partials.sidebar')</div>
            <main class="space-y-6 lg:col-span-3">
                <form method="POST" action="{{ route('admin.modules.store') }}" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row">@csrf<label class="flex-1 text-sm font-medium text-slate-700">Nama modul<input name="name" value="{{ old('name') }}" required maxlength="100" class="mt-1 w-full rounded-xl border-slate-300"></label><button class="self-end rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white">Tambah modul</button></form>
                @error('name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Nama modul</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse ($modules as $module)<tr><td class="px-5 py-4 font-medium text-slate-800">{{ $module->name }}</td><td class="px-5 py-4 text-right"><form method="POST" action="{{ route('admin.modules.destroy', $module) }}" onsubmit="return confirm('Hapus modul ini?')">@csrf @method('DELETE')<button class="text-sm font-semibold text-rose-600">Hapus</button></form></td></tr>@empty<tr><td colspan="2" class="px-5 py-10 text-center text-slate-500">Belum ada modul.</td></tr>@endforelse</tbody></table></div>
            </main>
        </div>
    </div>
</x-app-layout>
