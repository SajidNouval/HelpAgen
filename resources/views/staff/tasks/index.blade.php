<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-sky-600">Portal Staff</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $page === 'progress' ? 'Progress' : 'Task' }}</h1>

        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('staff.partials.sidebar')

            <main class="min-w-0 space-y-8 lg:col-span-3">
                @if ($page === 'tasks')
                <section>
                    <div class="mb-4 flex items-end justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">Task Masuk</h2><span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $incomingTasks->total() }} tugas</span></div>
                    <form method="GET" action="{{ route('staff.tasks.index') }}" class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-64"><input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Judul, deskripsi, proyek, kategori..." class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="sort" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="newest" @selected($filters['sort'] === 'newest')>Terbaru ke lama</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama ke terbaru</option></select></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="priority" aria-label="Tingkat kebutuhan" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="" @selected($filters['priority'] === '')>Semua tingkat kebutuhan</option><option value="low" @selected($filters['priority'] === 'low')>Reguler</option><option value="medium" @selected($filters['priority'] === 'medium')>Mendesak</option><option value="high" @selected($filters['priority'] === 'high')>Sangat mendesak</option></select></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="request_kind" aria-label="Jenis kebutuhan" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="" @selected($filters['request_kind'] === '')>Semua kebutuhan</option><option value="regular" @selected($filters['request_kind'] === 'regular')>Perubahan reguler</option><option value="urgent" @selected($filters['request_kind'] === 'urgent')>Kebutuhan mendesak</option></select></label>
                        <button type="submit" class="rounded-lg border border-sky-200 px-4 py-2.5 text-sm font-semibold text-sky-700 hover:bg-sky-50">Cari</button>
                    </form>
                    <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                        <table class="w-full min-w-0 table-fixed divide-y divide-sky-100 text-left text-xs sm:text-sm">
                            <thead class="bg-sky-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[30%] px-2 py-3 sm:px-4">Tugas</th><th class="w-[15%] px-1 py-3 sm:px-3">Kategori</th><th class="w-[14%] px-1 py-3 sm:px-3">Status</th><th class="w-[17%] px-1 py-3 sm:px-3">Estimasi selesai</th><th class="w-[24%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-sky-50">
                                @forelse ($incomingTasks as $task)
                                    <tr x-data="{ detailOpen: false }" x-on:keydown.escape.window="detailOpen = false" class="hover:bg-sky-50/60">
                                        <td class="px-3 py-3"><p title="{{ $task->title }}" class="truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 truncate text-xs text-slate-500">{{ $task->project->title }} · {{ $task->project->customer->name }}</p></td>
                                        <td class="truncate px-3 py-3 text-slate-700">{{ $task->category->name }}</td>
                                        <td class="px-3 py-3"><span class="whitespace-nowrap rounded-full bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800">Pending</span></td>
                                        <td class="whitespace-nowrap px-3 py-3 text-slate-700">{{ $task->estimated_end_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-3 py-3"><div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                                            <button type="button" x-on:click="detailOpen = true; $nextTick(() => $refs.detailClose.focus())" class="rounded-lg border border-sky-200 px-3 py-2 text-xs font-semibold text-sky-700 hover:bg-sky-50">Detail</button>
                                            @if (! $task->staff_id && $task->status === 'pending')
                                                <form method="POST" action="{{ route('staff.tasks.accept', $task) }}" onsubmit="return confirm('Terima tugas ini?')">@csrf<button type="submit" class="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700">Terima</button></form>
                                            @endif
                                        </div>@include('staff.partials.task-detail-modal', ['task' => $task])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada tugas pada kategori Anda.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="flex flex-col gap-3 border-t border-sky-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $incomingTasks->firstItem() ?? 0 }}–{{ $incomingTasks->lastItem() ?? 0 }} dari {{ $incomingTasks->total() }} tugas</p>{{ $incomingTasks->links() }}</div>
                    </div>
                </section>
                @else
                <section>
                    <div class="mb-4 flex items-end justify-between gap-3"><h2 class="text-xl font-bold text-slate-900">In Progress</h2><span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $staffTasks->total() }} tugas</span></div>
                    <form method="GET" action="{{ route('staff.progress.index') }}" class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-64"><input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Judul, deskripsi, proyek, kategori..." class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="sort" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="newest" @selected($filters['sort'] === 'newest')>Terbaru ke lama</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama ke terbaru</option></select></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="status" aria-label="Status" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="" @selected(! $filters['status'])>Semua status</option><option value="in_progress" @selected($filters['status'] === 'in_progress')>Dikerjakan</option><option value="in_review" @selected($filters['status'] === 'in_review')>Diperiksa</option><option value="completed" @selected($filters['status'] === 'completed')>Selesai</option></select></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="priority" aria-label="Tingkat kebutuhan" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="" @selected($filters['priority'] === '')>Semua tingkat kebutuhan</option><option value="low" @selected($filters['priority'] === 'low')>Reguler</option><option value="medium" @selected($filters['priority'] === 'medium')>Mendesak</option><option value="high" @selected($filters['priority'] === 'high')>Sangat mendesak</option></select></label>
                        <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="request_kind" aria-label="Jenis kebutuhan" x-on:change="$el.form.requestSubmit()" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"><option value="" @selected($filters['request_kind'] === '')>Semua kebutuhan</option><option value="regular" @selected($filters['request_kind'] === 'regular')>Perubahan reguler</option><option value="urgent" @selected($filters['request_kind'] === 'urgent')>Kebutuhan mendesak</option></select></label>
                        <button type="submit" class="rounded-lg border border-sky-200 px-4 py-2.5 text-sm font-semibold text-sky-700 hover:bg-sky-50">Cari</button>
                    </form>
                    <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                        <table class="w-full min-w-0 table-fixed divide-y divide-sky-100 text-left text-xs sm:text-sm">
                            <thead class="bg-sky-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[28%] px-2 py-3 sm:px-4">Tugas</th><th class="w-[14%] px-1 py-3 sm:px-3">Kategori</th><th class="w-[14%] px-1 py-3 sm:px-3">Status</th><th class="w-[17%] px-1 py-3 sm:px-3">Estimasi / waktu</th><th class="w-[27%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-sky-50">
                                @forelse ($staffTasks as $task)
                                    <tr x-data="{ detailOpen: false, logOpen: @js($errors->any() && (string) old('_log_task_id') === (string) $task->id) }" x-on:keydown.escape.window="detailOpen = false; logOpen = false" class="hover:bg-sky-50/60">
                                        <td class="px-3 py-3"><p title="{{ $task->title }}" class="truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 truncate text-xs text-slate-500">{{ $task->project->title }} · {{ $task->project->customer->name }}</p></td>
                                        <td class="truncate px-3 py-3 text-slate-700">{{ $task->category->name }}</td>
                                        <td class="px-3 py-3">@if ($task->status === 'completed')<span class="whitespace-nowrap rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">Selesai</span>@elseif ($task->status === 'in_review')<span class="whitespace-nowrap rounded-full bg-violet-50 px-2 py-1 text-[11px] font-semibold text-violet-700">Diperiksa</span>@else<span class="whitespace-nowrap rounded-full bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700">Dikerjakan</span>@endif</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-slate-700">@if ($task->status === 'completed')<span class="font-semibold">{{ number_format((float) ($task->actual_hours_display ?? $task->actual_hours ?? 0), 2, ',', '.') }} jam</span>@else{{ $task->estimated_end_date?->format('d/m/Y') ?? '-' }}@endif</td>
                                        <td class="px-3 py-3"><div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                                            <button type="button" x-on:click="detailOpen = true; $nextTick(() => $refs.detailClose.focus())" class="rounded-lg border border-sky-200 px-3 py-2 text-xs font-semibold text-sky-700 hover:bg-sky-50">Detail</button>
                                            @if ($task->status === 'in_progress')
                                                <button type="button" x-on:click="logOpen = true; $nextTick(() => $refs.logInput.focus())" class="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700">Log</button>
                                                <form method="POST" action="{{ route('staff.tasks.review', $task) }}" onsubmit="return confirm('Ajukan tugas ini untuk peninjauan akhir?')">@csrf<button type="submit" class="rounded-lg bg-sky-600 px-3 py-2 text-xs font-semibold text-white hover:bg-sky-700">Ajukan Peninjauan</button></form>
                                            @elseif ($task->status === 'in_review')
                                                <form method="POST" action="{{ route('staff.tasks.complete', $task) }}" onsubmit="return confirm('Selesaikan tugas ini setelah peninjauan?')">@csrf<button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Selesaikan</button></form>
                                            @elseif ($task->status === 'completed')
                                                <a href="{{ route('staff.tasks.show', $task) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Riwayat</a>
                                            @endif
                                        </div>@include('staff.partials.task-detail-modal', ['task' => $task])@if ($task->status === 'in_progress')@include('staff.partials.task-log-modal', ['task' => $task])@endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada tugas yang diterima atau di-assign kepada Anda.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="flex flex-col gap-3 border-t border-sky-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $staffTasks->firstItem() ?? 0 }}–{{ $staffTasks->lastItem() ?? 0 }} dari {{ $staffTasks->total() }} tugas</p>{{ $staffTasks->links() }}</div>
                    </div>
                </section>
                @endif
            </main>
        </div>
    </div>
</x-app-layout>
