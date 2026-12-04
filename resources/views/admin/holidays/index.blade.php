<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Kalender Kerja</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Holidays</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main x-data="{ addOpen: @js($errors->any() && old('_holiday_id') === null) }" x-on:keydown.escape.window="addOpen = false" class="min-w-0 space-y-6 lg:col-span-3">
                <x-flash-messages />

                <section x-data="holidayCalendar(@js($calendarHolidays->mapWithKeys(fn ($holiday) => [$holiday->holiday_date->toDateString() => $holiday->description])))" data-year="{{ $calendarMonth->year }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:px-7">
                        <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kalender Hari Libur</p><h2 class="mt-1 text-2xl font-semibold capitalize text-slate-900">{{ $calendarMonth->locale('id')->translatedFormat('F Y') }}</h2></div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.holidays.index', ['month' => $calendarMonth->subMonth()->month, 'year' => $calendarMonth->subMonth()->year]) }}" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-lg text-slate-600 hover:bg-slate-50" aria-label="Bulan sebelumnya">&larr;</a>
                            <a href="{{ route('admin.holidays.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Hari ini</a>
                            <a href="{{ route('admin.holidays.index', ['month' => $calendarMonth->addMonth()->month, 'year' => $calendarMonth->addMonth()->year]) }}" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-lg text-slate-600 hover:bg-slate-50" aria-label="Bulan berikutnya">&rarr;</a>
                        </div>
                    </header>
                    <div class="p-4 sm:p-6">
                        <div class="grid grid-cols-7 overflow-hidden rounded-t-xl border-l border-t border-slate-200 bg-slate-50 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-600 sm:text-xs"><span class="border-b border-r border-slate-200 py-2.5 text-rose-600 sm:py-3">Minggu</span><span class="border-b border-r border-slate-200 py-2.5 sm:py-3">Senin</span><span class="border-b border-r border-slate-200 py-2.5 sm:py-3">Selasa</span><span class="border-b border-r border-slate-200 py-2.5 sm:py-3">Rabu</span><span class="border-b border-r border-slate-200 py-2.5 sm:py-3">Kamis</span><span class="border-b border-r border-slate-200 py-2.5 sm:py-3">Jumat</span><span class="border-b border-r border-slate-200 py-2.5 text-slate-500 sm:py-3">Sabtu</span></div>
                        <div class="grid grid-cols-7 border-l border-slate-200">
                            @foreach ($calendarDays as $day)
                                @php($calendarHoliday = $calendarHolidays->get($day->toDateString()))
                                @php($dateKey = $day->toDateString())
                                <button type="button" x-on:click="selectDate('{{ $dateKey }}')" x-bind:title="holidayName('{{ $dateKey }}') || '{{ $day->locale('id')->translatedFormat('l, d F Y') }}'" class="group min-h-[76px] min-w-0 border-b border-r border-slate-200 p-1.5 text-left transition hover:bg-indigo-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500 sm:min-h-28 sm:p-2.5 {{ $day->month !== $calendarMonth->month ? 'bg-slate-50' : ($calendarHoliday ? 'bg-rose-50/70' : ($day->isWeekend() ? 'bg-slate-50/70' : 'bg-white')) }}">
                                    <div class="flex items-center justify-between gap-1"><span x-bind:class="holidayName('{{ $dateKey }}') && {{ $day->isToday() ? 'false' : 'true' }} ? 'text-rose-600' : ''" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $day->isToday() ? 'bg-indigo-600 text-white shadow-sm' : (($calendarHoliday || $day->isSunday()) && $day->month === $calendarMonth->month ? 'text-rose-600' : ($day->month === $calendarMonth->month ? 'text-slate-700' : 'text-slate-300')) }}">{{ $day->day }}</span>
                                        @if ($calendarHoliday)<span class="hidden rounded-full bg-rose-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-rose-700 sm:inline">Libur</span>@elseif ($day->isSunday())<span class="sr-only">Minggu</span>@endif
                                    </div>
                                    <span x-show="holidayName('{{ $dateKey }}')" x-cloak x-text="holidayName('{{ $dateKey }}')" class="mt-1.5 block max-h-9 overflow-hidden break-words rounded-md bg-rose-100 px-1.5 py-1 text-left text-[9px] font-medium leading-3 text-rose-700 sm:mt-2 sm:max-h-10 sm:text-[11px] sm:leading-4"></span>
                                    <span x-show="selectedDate === '{{ $dateKey }}' && !holidayName('{{ $dateKey }}')" x-cloak class="mt-1 block text-[9px] text-slate-500 sm:text-[11px]">Tidak ada hari libur</span>
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500"><span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>Hari libur / Minggu</span><span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>Akhir pekan</span><span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-indigo-600"></span>Hari ini</span><span class="text-[11px]">Arahkan kursor atau ketuk tanggal untuk melihat detail.</span></div>
                    </div>
                </section>

                <section class="flex flex-col justify-between gap-4 rounded-2xl bg-indigo-700 p-5 text-white sm:flex-row sm:items-center sm:p-6">
                    <div><h2 class="text-lg font-semibold">Sinkronisasi libur nasional</h2><p class="mt-1 text-sm text-indigo-100">Sinkronkan tanggal merah tahun berjalan ke kalender dan daftar hari libur.</p></div>
                    <form method="POST" action="{{ route('admin.holidays.sync') }}">@csrf<button type="submit" class="whitespace-nowrap rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm hover:bg-indigo-50">Sync Libur Nasional {{ now(config('app.timezone'))->year }}</button></form>
                </section>

                <section>
                    <div class="mb-4"><h2 class="text-xl font-bold text-slate-900">Daftar Hari Libur</h2></div>
                    <div class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                        <form method="GET" action="{{ route('admin.holidays.index') }}" class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-end" x-data="{ searchTimer: null }">
                            <label class="w-full sm:w-64"><input type="search" name="q" aria-label="Cari hari libur" value="{{ $filters['search'] }}" placeholder="Cari keterangan atau tanggal..." x-on:input="clearTimeout(searchTimer); searchTimer = setTimeout(() => $el.form.requestSubmit(), 400)" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                            <label class="w-full sm:w-44"><select name="list_year" aria-label="Filter tahun" x-on:change="$el.form.requestSubmit()" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua tahun</option>@foreach ($holidayYears as $holidayYear)<option value="{{ $holidayYear }}" @selected((string) $filters['listYear'] === (string) $holidayYear)>{{ $holidayYear }}</option>@endforeach</select></label>
                        </form>
                        <button type="button" x-on:click="addOpen = true" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">+ Tambah Hari Libur</button>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                        <table class="w-full min-w-0 table-fixed divide-y divide-indigo-100 text-left text-xs sm:text-sm">
                            <thead class="bg-indigo-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[26%] px-2 py-3 sm:px-4">Tanggal</th><th class="w-[54%] px-1 py-3 sm:px-3">Keterangan</th><th class="w-[20%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-indigo-50">
                                @forelse ($holidays as $holiday)
                                    @php($editingThisHoliday = (string) old('_holiday_id') === (string) $holiday->id)
                                    <tr x-data="{ editOpen: @js($errors->any() && $editingThisHoliday), deleteOpen: false }" x-on:keydown.escape.window="editOpen = false; deleteOpen = false" class="hover:bg-indigo-50/50">
                                        <td class="break-words px-2 py-3 text-[10px] font-semibold text-slate-900 sm:px-4 sm:py-4 sm:text-sm">{{ $holiday->holiday_date->locale('id')->translatedFormat('d F Y') }}</td><td class="break-words px-1 py-3 text-[10px] text-slate-600 sm:px-3 sm:py-4 sm:text-sm">{{ $holiday->description }}</td>
                                        <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap justify-end gap-1"><button type="button" x-on:click="editOpen = true" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Edit</button><button type="button" x-on:click="deleteOpen = true" class="rounded-lg border border-rose-200 px-1.5 py-1.5 text-[9px] font-semibold text-rose-700 hover:bg-rose-50 sm:px-3 sm:py-2 sm:text-xs">Hapus</button></div>

                                            <div x-cloak x-show="editOpen" x-transition.opacity x-on:click.self="editOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-holiday-title-{{ $holiday->id }}">
                                                <section x-show="editOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl"><header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kalender Kerja</p><h2 id="edit-holiday-title-{{ $holiday->id }}" class="mt-1 text-lg font-bold text-slate-900">Edit Hari Libur</h2></div><button type="button" x-on:click="editOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                                                    <form method="POST" action="{{ route('admin.holidays.update', $holiday) }}" class="grid gap-4 p-5 sm:p-6">@csrf @method('PUT')<input type="hidden" name="_holiday_id" value="{{ $holiday->id }}"><label class="text-sm font-medium text-slate-700">Tanggal<input type="date" name="holiday_date" value="{{ $editingThisHoliday ? old('holiday_date', $holiday->holiday_date->toDateString()) : $holiday->holiday_date->toDateString() }}" required class="mt-1 w-full rounded-lg border-gray-300"></label><label class="text-sm font-medium text-slate-700">Keterangan<input name="description" value="{{ $editingThisHoliday ? old('description', $holiday->description) : $holiday->description }}" required maxlength="255" class="mt-1 w-full rounded-lg border-gray-300"></label><div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="editOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button></div></form>
                                                </section>
                                            </div>
                                            <div x-cloak x-show="deleteOpen" x-transition.opacity x-on:click.self="deleteOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="delete-holiday-title-{{ $holiday->id }}"><section x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 id="delete-holiday-title-{{ $holiday->id }}" class="text-lg font-bold text-slate-900">Hapus Hari Libur?</h2><p class="mt-2 text-sm leading-6 text-slate-600">{{ $holiday->holiday_date->locale('id')->translatedFormat('d F Y') }} · {{ $holiday->description }}</p><div class="mt-6 flex justify-end gap-3"><button type="button" x-on:click="deleteOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}">@csrf @method('DELETE')<button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Hapus</button></form></div></section></div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-5 py-12 text-center text-slate-500">Belum ada hari libur terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $holidays->firstItem() ?? 0 }}–{{ $holidays->lastItem() ?? 0 }} dari {{ $holidays->total() }} hari libur</p>{{ $holidays->links() }}</div>
                    </div>
                </section>

                <div x-cloak x-show="addOpen" x-transition.opacity x-on:click.self="addOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="add-holiday-title">
                    <section x-show="addOpen" x-transition class="w-full max-w-xl rounded-2xl bg-white shadow-2xl"><header class="flex items-start justify-between gap-4 border-b border-indigo-100 p-5 sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Kalender Kerja</p><h2 id="add-holiday-title" class="mt-1 text-lg font-bold text-slate-900">Tambah Hari Libur</h2></div><button type="button" x-on:click="addOpen = false" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">&#10005;</button></header>
                        <form method="POST" action="{{ route('admin.holidays.store') }}" class="grid gap-4 p-5 sm:p-6">@csrf<label class="text-sm font-medium text-slate-700">Tanggal<input type="date" name="holiday_date" value="{{ old('holiday_date') }}" required class="mt-1 w-full rounded-lg border-gray-300"></label><label class="text-sm font-medium text-slate-700">Keterangan<input name="description" value="{{ old('description') }}" required maxlength="255" placeholder="Nama hari libur" class="mt-1 w-full rounded-lg border-gray-300"></label><div class="flex justify-end gap-3 border-t border-indigo-100 pt-4"><button type="button" x-on:click="addOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</button><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Hari Libur</button></div></form>
                    </section>
                </div>
            </main>
        </div>
    </div>
    <script>
        (() => {
            const renderedDate = @js(now(config('app.timezone'))->toDateString());
            const jakartaDate = () => {
                const parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
                }).formatToParts(new Date()).reduce((result, part) => {
                    result[part.type] = part.value;
                    return result;
                }, {});

                return `${parts.year}-${parts.month}-${parts.day}`;
            };
            const refreshAfterDateChange = () => {
                if (jakartaDate() !== renderedDate) {
                    window.location.replace(@js(route('admin.holidays.index')));
                    return;
                }

                window.setTimeout(refreshAfterDateChange, 30000);
            };

            window.setTimeout(refreshAfterDateChange, 30000);
        })();
    </script>
</x-app-layout>
