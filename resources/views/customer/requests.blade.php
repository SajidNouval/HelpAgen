<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Portal Customer</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            <aside class="border-b border-slate-200 pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6">
                <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
                <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu customer">
                    <a href="{{ route('customer.dashboard') }}" aria-current="page" class="text-sm font-semibold uppercase tracking-wide text-sky-700">Dashboard</a>
                    <a href="{{ route('customer.form') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 transition-colors hover:text-slate-950">Form</a>
                </nav>
            </aside>
            <div class="min-w-0 lg:col-span-3">
                <section class="min-w-0">
            <div class="mb-4 flex items-end justify-between"><div><p class="text-sm font-medium text-sky-600">Pemantauan</p><h2 class="text-xl font-bold text-slate-900">Riwayat pengajuan</h2></div><span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-medium text-sky-700">{{ $tasks->total() }} tugas</span></div>
            <form method="GET" action="{{ route('customer.dashboard') }}" class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end" x-data="{ searchTimer: null }">
                    <label class="w-full text-xs font-semibold text-slate-600 sm:w-64"><input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Search" x-on:input="clearTimeout(searchTimer); searchTimer = setTimeout(() => $el.form.requestSubmit(), 400)" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"></label>
                    <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="sort" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="newest" @selected($filters['sort'] === 'newest')>Terbaru ke lama</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama ke terbaru</option></select></label>
                    <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="status" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="">Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu / Pending</option><option value="in_progress" @selected($filters['status'] === 'in_progress')>Sedang dikerjakan</option><option value="in_review" @selected($filters['status'] === 'in_review')>Sedang diperiksa</option><option value="completed" @selected($filters['status'] === 'completed')>Selesai</option></select></label>
            </form>
            <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                <div class="w-full"><table class="w-full min-w-0 table-fixed divide-y divide-sky-100 text-left text-xs sm:text-sm">
                    <thead class="bg-sky-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[40%] px-2 py-3 sm:px-4">Pengajuan</th><th class="w-[25%] pl-5 pr-1 py-3 sm:pl-5 sm:pr-4">Status</th><th class="w-[25%] pl-5 pr-1 py-3 sm:pl-5 sm:pr-4">Estimasi selesai</th><th class="w-[10%] px-0.5 py-3 text-center sm:px-3">Detail</th><th class="w-[10%] px-0.5 py-3 text-center sm:px-3">Log</th></tr></thead>
                    <tbody class="divide-y divide-sky-50">
                        @forelse ($tasks as $task)
                            <tr x-data="{ detailOpen: false, trackingOpen: false }" x-on:keydown.escape.window="detailOpen = false; trackingOpen = false" class="transition hover:bg-sky-50/60"><td class="px-2 py-3 sm:px-4 sm:py-4"><p title="{{ $task->title }}" class="max-w-full truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 max-w-full truncate text-[10px] text-slate-500 sm:text-xs">{{ $task->type === 'new_program' ? 'Proyek baru' : 'Modifikasi' }} · {{ $task->project->title }}</p></td>
                                <td class="break-words pl-5 pr-0 py-3 sm:pl-5 sm:pr-4 sm:py-4">@if ($task->status === 'completed')<span class="rounded-full bg-emerald-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-emerald-700">Selesai</span>@elseif ($task->status === 'in_review')<span class="rounded-full bg-violet-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-violet-700">Sedang Diperiksa</span>@elseif ($task->staff)<span class="rounded-full bg-blue-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-blue-700">Progress</span>@else<span class="rounded-full bg-amber-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-amber-800">Pending</span>@endif</td>
                                @php($estimate = $estimates[$task->id])
                                <td class="break-words pl-5 pr-0 py-3 align-top text-[10px] text-gray-700 sm:pl-5 sm:pr-4 sm:py-4 sm:text-sm">
                                    @if ($task->status === 'completed')
                                        <p class="font-semibold">Durasi: {{ number_format((float) ($task->actual_hours_display ?? $task->actual_hours ?? 0), 2, ',', '.') }} jam</p>
                                    @elseif ($task->status === 'in_review')
                                        <p class="text-xl font-semibold text-violet-700" title="Waktu pemeriksaan tidak ditentukan">~</p>
                                        <p class="mt-1 text-xs text-violet-700">Menunggu pemeriksaan</p>
                                    @else
                                        <p class="font-semibold">{{ number_format($estimate['min_hours'], 0, ',', '.') }}@if ($estimate['max_hours'] > $estimate['min_hours'])-{{ number_format($estimate['max_hours'], 0, ',', '.') }}@endif jam</p>
                                    @endif
                                    @if ($task->status !== 'in_review' && $estimate['min_end_date'])
                                        <p class="mt-1 text-xs text-gray-500">{{ $estimate['min_end_date']->format('d/m/Y') }}@if ($estimate['max_end_date'] && ! $estimate['max_end_date']->equalTo($estimate['min_end_date'])) - {{ $estimate['max_end_date']->format('d/m/Y') }}@endif</p>
                                    @elseif ($estimate['staff_count'] === 0)
                                        <p class="mt-1 text-xs text-amber-700">Belum ada staff untuk kategori ini</p>
                                    @endif
                                </td>
                                <td class="px-0 py-3 text-center align-top sm:px-3 sm:py-4">
                                    <button type="button" aria-label="Detail pengajuan" title="Detail pengajuan" x-on:click="detailOpen = true; $nextTick(() => $refs.detailClose.focus())" class="inline-flex h-7 translate-x-0.5 items-center justify-center rounded-md border border-sky-200 px-1.5 text-[9px] font-semibold text-sky-700 hover:bg-sky-50 sm:h-auto sm:rounded-lg sm:px-2.5 sm:py-2 sm:text-xs">Detail</button>
                                    <div x-cloak x-show="detailOpen" x-transition.opacity x-on:click.self="detailOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="request-detail-title-{{ $task->id }}">
                                        <section x-show="detailOpen" x-transition class="max-h-[88vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                                            <header class="sticky top-0 flex items-start justify-between gap-4 border-b border-sky-100 bg-white/95 p-5 backdrop-blur sm:p-6">
                                                <div class="min-w-0 text-left"><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Detail pengajuan</p><h2 id="request-detail-title-{{ $task->id }}" class="mt-1 break-words text-lg font-bold text-slate-900">{{ $task->title }}</h2></div>
                                                <button type="button" x-ref="detailClose" x-on:click="detailOpen = false" aria-label="Tutup detail pengajuan" class="shrink-0 rounded-lg p-2 text-slate-500 hover:bg-sky-50 hover:text-slate-800">&#10005;</button>
                                            </header>
                                            <div class="space-y-5 p-5 sm:p-6">
                                                <dl class="grid gap-4 sm:grid-cols-2"><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Pembuat</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $task->project->customer->name }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Staff</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $task->staff?->name ?? '-' }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Kategori</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $task->category->name }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Klasifikasi</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($task->classification) }}</dd></div></dl>
                                                
                                                <div class="text-left"><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deskripsi</h3><p class="mt-1 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700">{{ $task->description ?: 'Tidak ada deskripsi.' }}</p></div>
                                            </div>
                                        </section>
                                    </div>
                                </td>
                                <td class="px-0 py-3 text-center align-top sm:px-3 sm:py-4">
                                    <button type="button" aria-label="Lihat log" title="Lihat log" x-on:click="trackingOpen = true; $nextTick(() => $refs.trackingClose.focus())" class="inline-flex h-7 items-center justify-center rounded-md border border-sky-200 px-1.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-50 sm:h-auto sm:rounded-lg sm:px-2.5 sm:py-2 sm:text-xs">Log</button>
                                    <div x-cloak x-show="trackingOpen" x-transition.opacity x-on:click.self="trackingOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="tracking-title-{{ $task->id }}">
                                        <section x-show="trackingOpen" x-transition class="max-h-[88vh] w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                                            <header class="flex min-w-0 items-start justify-between gap-4 border-b border-gray-200 p-5 sm:p-6">
                                                <div class="min-w-0 flex-1 text-left"><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Tracking pekerjaan</p><h2 id="tracking-title-{{ $task->id }}" class="mt-1 break-words text-left font-bold text-slate-900 [overflow-wrap:anywhere]">{{ $task->title }}</h2><p class="mt-1 break-words text-sm text-slate-500 [overflow-wrap:anywhere]">{{ $task->project->title }} · Staff {{ $task->staff?->name ?? 'Belum ditugaskan' }}</p></div>
                                                <button type="button" x-ref="trackingClose" x-on:click="trackingOpen = false" aria-label="Tutup tracking" class="shrink-0 rounded-lg p-2 text-slate-500 hover:bg-sky-50 hover:text-slate-800">&#10005;</button>
                                            </header>
                                            <div class="max-h-[calc(88vh-6rem)] overflow-y-auto p-5 sm:p-6">
                                                <ol class="space-y-5">
                                                    @forelse ($task->activityLogs as $activity)
                                                        <li class="relative border-l-2 border-indigo-100 pl-5">
                                                            <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full {{ $activity->type === 'completed' ? 'bg-emerald-600' : 'bg-sky-600' }}"></span>
                                                            <div class="grid grid-cols-[minmax(110px,0.8fr)_minmax(0,2fr)] gap-3 text-left sm:gap-5">
                                                                <div class="border-r border-slate-200 pr-3 sm:pr-5"><h3 class="break-words font-semibold text-gray-900">{{ $activity->label }}</h3><time class="mt-1 block text-xs leading-5 text-gray-500"><span class="block">{{ $activity->happened_at->timezone(config('app.timezone'))->format('d/m/Y') }}</span><span class="block">{{ $activity->happened_at->timezone(config('app.timezone'))->format('H:i') }} WIB</span></time><p class="mt-1 break-words text-xs text-gray-500">{{ $activity->actor?->name ?? 'Sistem' }}</p></div>
                                                                <p class="whitespace-pre-line break-words text-left text-sm text-gray-700">{{ $activity->message }}</p>
                                                            </div>
                                                        </li>
                                                    @empty
                                                        <li class="text-sm text-gray-500">Belum ada aktivitas pada tugas ini.</li>
                                                    @endforelse
                                                </ol>
                                            </div>
                                        </section>
                                    </div>
                                </td>
                            </tr>
                        @empty <tr><td colspan="5" class="px-5 py-12 text-center text-gray-500">Belum ada pengajuan. Buka menu Form untuk membuat pengajuan.</td></tr> @endforelse
                    </tbody>
                </table></div>
                <div class="flex flex-col gap-3 border-t border-sky-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $tasks->firstItem() ?? 0 }}-{{ $tasks->lastItem() ?? 0 }} dari {{ $tasks->total() }} pengajuan</p>{{ $tasks->links() }}</div>
            </div>
        </section>
            </div>
        </div>
    </div>
</x-app-layout>
