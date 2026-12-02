<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-indigo-600">Portal Admin</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Penugasan Tugas</h1>
            <p class="mt-1 text-sm text-gray-500">Tugas terbaru tampil lebih dahulu. Assign tugas langsung kepada Staff yang sesuai kategorinya.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <section>
            <div class="mb-4 flex items-end justify-between gap-3">
                <div><h2 class="text-xl font-bold text-gray-900">Daftar tugas berjalan</h2><p class="mt-1 text-sm text-gray-500">Semua pengajuan yang belum berstatus selesai.</p></div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $openTasks->count() }} tugas</span>
            </div>
            <div class="space-y-4">
                @forelse ($openTasks as $task)
                    @php($canAssign = $task->staff_id === null && $task->status === 'pending')
                    @php($eligibleStaff = $staffByCategory->get($task->category_id, collect()))
                    <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" @if ($canAssign) x-data="assignmentPreview('{{ route('admin.tasks.preview', $task) }}', '{{ $task->classification }}')" @endif>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $task->title }}</h3>
                                    <span class="rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700">{{ $task->category->name }}</span>
                                    @if ($task->status === 'in_review')
                                        <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Sedang Diperiksa</span>
                                    @elseif ($task->staff)
                                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Dikerjakan oleh {{ $task->staff->name }}</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu Staff</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-gray-500">{{ $task->project->customer->name }} · {{ $task->project->title }} · {{ $task->type === 'new_program' ? 'Proyek baru' : 'Modifikasi' }}</p>
                            </div>
                            <div class="text-right text-sm"><p class="text-gray-500">Estimasi selesai</p><p class="font-semibold text-gray-900">{{ $task->estimated_end_date?->format('d/m/Y') ?? 'Belum ditentukan' }}</p></div>
                        </div>
                        @if ($task->description)<p class="mt-3 whitespace-pre-line text-sm text-gray-700">{{ $task->description }}</p>@endif
                        @if ($canAssign)
                            <form method="POST" action="{{ route('admin.tasks.assign', $task) }}" class="mt-5 grid gap-3 border-t pt-4 md:grid-cols-[minmax(0,1fr)_auto]" x-on:submit="if (!staffId) { $event.preventDefault(); }">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <label class="text-sm font-medium text-gray-700">Klasifikasi
                                        <select name="classification" required class="mt-1 w-full rounded-lg border-gray-300" x-model="classification" x-on:change="loadPreview()"><option value="minor" @selected($task->classification === 'minor')>Minor · 80 jam</option><option value="major" @selected($task->classification === 'major')>Major · 240 jam</option></select>
                                    </label>
                                    <label class="text-sm font-medium text-gray-700">Staff spesialis {{ $task->category->name }}
                                        <select name="staff_id" required class="mt-1 w-full rounded-lg border-gray-300" x-model="staffId" x-on:change="loadPreview()"><option value="">Pilih Staff kategori sesuai</option>@foreach ($eligibleStaff as $member)<option value="{{ $member->id }}">{{ $member->name }} · {{ $member->daily_effective_hours }} jam/hari</option>@endforeach</select>
                                    </label>
                                    <div class="rounded-xl bg-gray-50 p-3 text-sm"><p class="font-semibold text-gray-700">Preview estimasi</p><p class="mt-1 text-gray-500" x-text="message">Pilih Staff untuk melihat estimasi antrean.</p><p x-show="endDate" class="mt-1 font-medium text-indigo-700"><span x-text="startDate"></span> — <span x-text="endDate"></span></p></div>
                                </div>
                                <div class="flex items-end"><button type="submit" @disabled($eligibleStaff->isEmpty()) class="w-full rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">Assign ke Staff</button></div>
                            </form>
                            @if ($eligibleStaff->isEmpty())<p class="mt-3 text-sm text-rose-700">Belum ada Staff dengan spesialisasi kategori ini. Atur kategori Staff terlebih dahulu.</p>@endif
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center"><h3 class="font-semibold text-gray-800">Belum ada tugas berjalan</h3></div>
                @endforelse
            </div>
        </section>

        <section>
            <div class="mb-4 flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold text-gray-900">Tugas selesai</h2><p class="mt-1 text-sm text-gray-500">Riwayat tugas yang sudah dituntaskan Staff.</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $completedTasks->count() }} tugas</span></div>
            <div class="space-y-3">
                @forelse ($completedTasks as $task)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold text-gray-900">{{ $task->title }}</h3><span class="rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700">{{ $task->category->name }}</span><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Selesai</span></div><p class="mt-1 text-sm text-gray-500">{{ $task->project->customer->name }} · {{ $task->project->title }} · Staff {{ $task->staff?->name ?? '—' }}</p></div>
                        <p class="text-sm text-gray-500">{{ $task->updated_at->format('d/m/Y') }}</p>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">Belum ada tugas selesai.</div>
                @endforelse
            </div>
        </section>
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