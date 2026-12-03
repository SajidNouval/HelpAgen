<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-indigo-600">Portal Admin</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Penugasan Tugas</h1>
            <p class="mt-1 text-sm text-gray-500">Tugas terbaru tampil lebih dahulu. Assign tugas langsung kepada Staff yang sesuai kategorinya.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 space-y-8 lg:col-span-3">
        <x-flash-messages />
        <section>
            <div class="mb-4 flex items-end justify-between gap-3">
                <div><h2 class="text-xl font-bold text-gray-900">Semua Tugas</h2><p class="mt-1 text-sm text-gray-500">Semua kategori dan status, diurutkan dari pengajuan terbaru.</p></div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $tasks->total() }} tugas</span>
            </div>
            <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                <div class="overflow-x-auto"><table class="w-full min-w-[1150px] table-fixed divide-y divide-indigo-100 text-left text-sm">
                    <thead class="bg-indigo-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-[230px] px-3 py-3">Tugas</th><th class="w-28 px-3 py-3">Kategori</th><th class="w-40 px-3 py-3">Status</th><th class="w-36 px-3 py-3">Staff</th><th class="w-36 px-3 py-3">Estimasi / waktu</th><th class="w-[440px] px-3 py-3 text-right">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-indigo-50">
                        @forelse ($tasks as $task)
                            @php($canAssign = $task->staff_id === null && $task->status === 'pending')
                            @php($eligibleStaff = $staffByCategory->get($task->category_id, collect()))
                            <tr @if ($canAssign) x-data="assignmentPreview('{{ route('admin.tasks.preview', $task) }}', '{{ $task->classification }}')" @endif class="hover:bg-indigo-50/50">
                                <td class="px-3 py-3"><p title="{{ $task->title }}" class="truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 truncate text-xs text-slate-500">{{ $task->project->title }} · {{ $task->project->customer->name }}</p></td>
                                <td class="truncate px-3 py-3 text-slate-700">{{ $task->category->name }}</td>
                                <td class="px-3 py-3">@if ($task->status === 'completed')<span class="whitespace-nowrap rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">Selesai</span>@elseif ($task->status === 'in_review')<span class="whitespace-nowrap rounded-full bg-violet-50 px-2 py-1 text-[11px] font-semibold text-violet-700">Sedang Diperiksa</span>@elseif ($task->staff)<span class="whitespace-nowrap rounded-full bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700">Dikerjakan</span>@else<span class="whitespace-nowrap rounded-full bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800">Menunggu Staff</span>@endif</td>
                                <td class="truncate px-3 py-3 text-slate-700">{{ $task->staff?->name ?? '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-slate-700">@if ($task->status === 'completed'){{ number_format((float) ($task->actual_hours_display ?? $task->actual_hours ?? 0), 2, ',', '.') }} jam {{ $task->estimated_end_date?->format('d/m/Y') ?? '-' }}@endif</td>
                                <td class="px-3 py-3"><div class="flex items-center justify-end gap-2">
                                    <button type="button" x-data x-on:click="$dispatch('open-task-detail-{{ $task->id }}')" class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Detail</button>
                                    @if ($canAssign)
                                        <form method="POST" action="{{ route('admin.tasks.assign', $task) }}" class="grid min-w-[310px] grid-cols-[1fr_1.1fr_auto] gap-1.5" x-on:submit="if (!staffId) { $event.preventDefault(); }">
                                            @csrf
                                            <select name="classification" required aria-label="Klasifikasi" class="min-w-0 rounded-lg border-gray-300 px-2 py-2 text-xs" x-model="classification" x-on:change="loadPreview()"><option value="minor" @selected($task->classification === 'minor')>Minor · 80 jam</option><option value="major" @selected($task->classification === 'major')>Major · 240 jam</option></select>
                                            <select name="staff_id" required aria-label="Staff tujuan" class="min-w-0 rounded-lg border-gray-300 px-2 py-2 text-xs" x-model="staffId" x-on:change="loadPreview()"><option value="">Pilih Staff</option>@foreach ($eligibleStaff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                                            <button type="submit" @disabled($eligibleStaff->isEmpty()) class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-gray-300">Assign</button>
                                            <p class="col-span-3 text-right text-[11px] text-slate-500" x-text="endDate ? `Estimasi ${startDate} — ${endDate}` : message">Pilih Staff untuk melihat estimasi.</p>
                                        </form>
                                    @endif
                                </div>
                                <div x-data="{ detailOpen: false }" x-on:open-task-detail-{{ $task->id }}.window="detailOpen = true" x-on:keydown.escape.window="detailOpen = false">
                                    @include('staff.partials.task-detail-modal', ['task' => $task])
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada tugas masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                <div class="flex flex-col gap-3 border-t border-indigo-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $tasks->firstItem() ?? 0 }}–{{ $tasks->lastItem() ?? 0 }} dari {{ $tasks->total() }} tugas</p>{{ $tasks->links() }}</div>
            </div>
        </section>
            </main>
        </div>
    </div>
    <script>
        function assignmentPreview(url, initialClassification) {
            return {
                staffId: '', classification: initialClassification, startDate: '', endDate: '', message: 'Pilih Staff untuk melihat estimasi antrean.',
                async loadPreview() {
                    this.startDate = ''; this.endDate = '';
                    if (!this.staffId) { this.message = 'Pilih Staff untuk melihat estimasi antrean.'; return; }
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
