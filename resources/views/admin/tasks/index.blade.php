<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-indigo-600">Portal Admin</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Task</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 space-y-8 lg:col-span-3">
        <x-flash-messages />
        <section>
            <div class="mb-4 flex items-end justify-between gap-3">
                <h2 class="text-xl font-bold text-slate-900">Semua Tugas</h2>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $tasks->total() }} tugas</span>
            </div>
            <form method="GET" action="{{ route('admin.tasks.index') }}" class="mb-4 flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-end">
                <label class="w-full text-xs font-semibold text-slate-600 sm:w-64"><input type="search" name="q" aria-label="Cari tugas" value="{{ $filters['search'] }}" placeholder="Judul, deskripsi, proyek, staff..." class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="sort" aria-label="Urutan" x-on:change="$el.form.requestSubmit()" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="newest" @selected($filters['sort'] === 'newest')>Terbaru ke lama</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama ke terbaru</option></select></label>
                <label class="w-full text-xs font-semibold text-slate-600 sm:w-44"><select name="status" aria-label="Status" x-on:change="$el.form.requestSubmit()" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="" @selected(! $filters['status'])>Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu Staff</option><option value="in_progress" @selected($filters['status'] === 'in_progress')>Dikerjakan</option><option value="in_review" @selected($filters['status'] === 'in_review')>Sedang diperiksa</option><option value="completed" @selected($filters['status'] === 'completed')>Selesai</option></select></label>
                <button type="submit" class="rounded-lg border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Cari</button>
            </form>
            <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                <table class="w-full min-w-0 table-fixed divide-y divide-indigo-100 text-left text-xs sm:text-sm">
                    <thead class="bg-indigo-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[28%] px-2 py-3 sm:px-4">Tugas</th><th class="w-[14%] px-1 py-3 sm:px-3">Status</th><th class="w-[14%] px-1 py-3 sm:px-3">Staff</th><th class="w-[44%] px-1 py-3 text-right sm:px-3">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-indigo-50">
                        @forelse ($tasks as $task)
                            @php($canAssign = $task->staff_id === null && $task->status === 'pending')
                            @php($eligibleStaff = $staffByCategory->get($task->category_id, collect()))
                            <tr @if ($canAssign) x-data="assignmentPreview('{{ route('admin.tasks.preview', $task) }}', '{{ $task->classification }}')" @endif class="hover:bg-indigo-50/50">
                                <td class="px-2 py-3 sm:px-4 sm:py-4"><p title="{{ $task->title }}" class="truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 truncate text-[9px] text-slate-500 sm:text-xs">{{ $task->project->title }} · {{ $task->project->customer->name }}</p></td>
                                <td class="px-1 py-3 sm:px-3">@if ($task->status === 'completed')<span class="whitespace-nowrap rounded-full bg-emerald-50 px-1.5 py-1 text-[9px] font-semibold text-emerald-700 sm:px-2 sm:text-[11px]">Selesai</span>@elseif ($task->status === 'in_review')<span class="whitespace-nowrap rounded-full bg-violet-50 px-1.5 py-1 text-[9px] font-semibold text-violet-700 sm:px-2 sm:text-[11px]">Sedang Diperiksa</span>@elseif ($task->staff)<span class="whitespace-nowrap rounded-full bg-blue-50 px-1.5 py-1 text-[9px] font-semibold text-blue-700 sm:px-2 sm:text-[11px]">Dikerjakan</span>@else<span class="whitespace-nowrap rounded-full bg-amber-50 px-1.5 py-1 text-[9px] font-semibold text-amber-800 sm:px-2 sm:text-[11px]">Menunggu Staff</span>@endif</td>
                                <td class="truncate px-1 py-3 text-[10px] text-slate-700 sm:px-3 sm:text-sm">{{ $task->staff?->name ?? '-' }}</td>
                                <td class="px-1 py-3 sm:px-3"><div class="flex flex-wrap items-start justify-end gap-1.5">
                                    <button type="button" x-data x-on:click="$dispatch('open-task-detail-{{ $task->id }}')" class="rounded-lg border border-indigo-200 px-1.5 py-1.5 text-[9px] font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-3 sm:py-2 sm:text-xs">Detail</button>
                                    @if ($canAssign)
                                        <form method="POST" action="{{ route('admin.tasks.assign', $task) }}" class="grid w-full min-w-0 grid-cols-1 gap-1.5 sm:w-auto sm:grid-cols-[minmax(100px,1fr)_minmax(110px,1.1fr)_auto]" x-on:submit="if (!staffId) { $event.preventDefault(); }">
                                            @csrf
                                            <select name="classification" required aria-label="Klasifikasi" class="min-w-0 rounded-lg border-gray-300 px-2 py-2 text-xs" x-model="classification" x-on:change="loadPreview()"><option value="minor" @selected($task->classification === 'minor')>Minor · 80 jam</option><option value="standar" @selected($task->classification === 'standar')>Standar · 160 jam</option><option value="besar" @selected($task->classification === 'besar')>Besar · 240 jam</option></select>
                                            <select name="staff_id" required aria-label="Staff tujuan" class="min-w-0 rounded-lg border-gray-300 px-2 py-2 text-xs" x-model="staffId" x-on:change="loadPreview()"><option value="">Pilih Staff</option>@foreach ($eligibleStaff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                                            <button type="submit" @disabled($eligibleStaff->isEmpty()) class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-gray-300">Assign</button>
                                            <p class="col-span-full text-right text-[10px] text-slate-500 sm:text-[11px]" x-text="endDate ? `Estimasi ${startDate} — ${endDate}` : message">Pilih Staff untuk melihat estimasi.</p>
                                        </form>
                                    @endif
                                </div>
                                <div x-data="{ detailOpen: false }" x-on:open-task-detail-{{ $task->id }}.window="detailOpen = true" x-on:keydown.escape.window="detailOpen = false">
                                    @include('staff.partials.task-detail-modal', ['task' => $task])
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-12 text-center text-slate-500">Belum ada tugas masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $tasks->firstItem() ?? 0 }}–{{ $tasks->lastItem() ?? 0 }} dari {{ $tasks->total() }} tugas</p>{{ $tasks->links() }}</div>
            </div>
        </section>
            </main>
        </div>
    </div>
    <script>
        function assignmentPreview(url, initialClassification) {
            return {
                staffId: '', classification: initialClassification, startDate: '', endDate: '',
                async loadPreview() {
                    this.startDate = ''; this.endDate = '';
                    if (!this.staffId) { this.message = ; return; }
                    this.message = 'Menghitung jadwal...';
                    try {
                        const response = await fetch(`${url}?staff_id=${encodeURIComponent(this.staffId)}&classification=${encodeURIComponent(this.classification)}`, { headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error('Staff tidak cocok dengan kategori tugas.');
                        const data = await response.json(); this.startDate = data.start_date; this.endDate = data.estimated_end_date; this.message = 'Estimasi mulai dan selesai:';
                    } catch (error) { this.message = error.message; }
                }
            }
        }
    </script>
</x-app-layout>
