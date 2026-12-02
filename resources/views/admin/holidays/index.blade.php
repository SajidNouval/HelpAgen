<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Kalender Kerja</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Holidays</h1></div></x-slot>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.8fr)]">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Tambah hari libur</h2>
                <form method="POST" action="{{ route('admin.holidays.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">@csrf
                    <label class="text-sm font-medium">Tanggal<input type="date" name="holiday_date" value="{{ old('holiday_date') }}" required class="mt-1 w-full rounded-lg border-gray-300"></label>
                    <label class="text-sm font-medium">Keterangan<input name="description" value="{{ old('description') }}" required maxlength="255" class="mt-1 w-full rounded-lg border-gray-300"></label>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white sm:col-span-2">Simpan tanggal libur</button>
                </form>
            </section>
            <section class="rounded-2xl bg-indigo-700 p-6 text-white">
                <h2 class="text-lg font-semibold">Sinkron libur nasional</h2>
                <p class="mt-2 text-sm text-indigo-100">Ambil kalender libur nasional dan cuti bersama untuk tahun {{ now(config('app.timezone'))->year }}.</p>
                <form method="POST" action="{{ route('admin.holidays.sync') }}" class="mt-5">@csrf<button type="submit" class="rounded-lg bg-white px-4 py-2 font-semibold text-indigo-700">Sync Libur Nasional</button></form>
            </section>
        </div>
        <section class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b px-6 py-4"><h2 class="font-semibold">Kalender hari libur</h2></div>
            <div class="divide-y divide-gray-100">
                @forelse ($holidays as $holiday)
                    <div class="grid gap-3 p-4 md:grid-cols-[1fr_2fr_auto]">
                        <form method="POST" action="{{ route('admin.holidays.update', $holiday) }}" class="grid gap-3 md:col-span-2 md:grid-cols-[1fr_2fr_auto]">@csrf @method('PUT')
                            <input type="date" name="holiday_date" value="{{ $holiday->holiday_date->toDateString() }}" required class="rounded-lg border-gray-300 text-sm">
                            <input name="description" value="{{ $holiday->description }}" required class="rounded-lg border-gray-300 text-sm">
                            <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">Simpan</button>
                        </form>
                        <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus tanggal libur ini?')">@csrf @method('DELETE')<button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-sm text-rose-700">Hapus</button></form>
                    </div>
                @empty <p class="p-6 text-sm text-gray-500">Belum ada tanggal libur.</p> @endforelse
            </div>
        </section>
    </div>
</x-app-layout>