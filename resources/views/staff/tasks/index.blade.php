<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-indigo-600">Portal Staff</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Daftar Tugas</h1>
            <p class="mt-1 text-sm text-gray-500">Tugas yang tampil sesuai kategori spesialisasi Anda.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <section>
            <div class="mb-4 flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold text-gray-900">Tugas berjalan</h2><p class="mt-1 text-sm text-gray-500">Terbaru ditampilkan lebih dahulu. Tugas kategori Anda dapat diterima jika belum diambil Staff lain.</p></div><span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $openTasks->count() }} tugas</span></div>
            <div class="space-y-4">
                @forelse ($openTasks as $task)
                    <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $task->title }}</h3>
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $task->category->name }}</span>
                                    @if ($task->status === 'in_review')
                                        <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Sedang Diperiksa</span>
                                    @elseif ($task->staff)
                                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Dikerjakan oleh {{ $task->staff->name }}</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Tersedia untuk diterima</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-gray-500">{{ $task->project->title }} · Customer {{ $task->project->customer->name }}</p>
                            </div>
                            <div class="text-right text-sm"><p class="text-gray-500">Estimasi selesai</p><p class="font-semibold text-gray-900">{{ $task->estimated_end_date?->format('d/m/Y') ?? 'Belum ditentukan' }}</p></div>
                        </div>
                        @if ($task->description)<p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $task->description }}</p>@endif
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-xl bg-gray-50 p-3"><p class="text-xs text-gray-500">Klasifikasi / Estimasi</p><p class="mt-1 font-semibold">{{ ucfirst($task->classification) }} · {{ number_format((float) $task->estimated_hours, 1) }} jam</p></div>
                            <div class="rounded-xl bg-gray-50 p-3"><p class="text-xs text-gray-500">Progres sisa jam</p><p class="mt-1 font-semibold">{{ number_format((float) $task->remaining_hours, 1) }} / {{ number_format((float) $task->estimated_hours, 1) }} jam</p><div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-200">@php($progress = $task->estimated_hours > 0 ? 100 * (1 - (float) $task->remaining_hours / (float) $task->estimated_hours) : 0)<div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $progress)) }}%"></div></div></div>
                            <div class="rounded-xl bg-gray-50 p-3"><p class="text-xs text-gray-500">Tanggal mulai</p><p class="mt-1 font-semibold">{{ $task->start_date?->format('d/m/Y') ?? 'Menunggu' }}</p></div>
                        </div>
                        @if (! $task->staff_id && $task->status === 'pending')
                            <form method="POST" action="{{ route('staff.tasks.accept', $task) }}" class="mt-4 border-t pt-4" onsubmit="return confirm('Terima tugas ini?')">@csrf<button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Terima Tugas</button></form>
                        @elseif ((int) $task->staff_id === (int) auth()->id() && $task->status === 'pending')
                            <form method="POST" action="{{ route('staff.tasks.start', $task) }}" class="mt-4 border-t pt-4">@csrf<button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Mulai Tugas</button></form>
                        @elseif ((int) $task->staff_id === (int) auth()->id() && $task->status === 'in_progress')
                            <div class="mt-4 flex flex-wrap gap-2 border-t pt-4"><a href="{{ route('staff.tasks.show', $task) }}" class="rounded-lg border border-gray-300 px-5 py-2.5 font-semibold text-gray-700 hover:bg-gray-50">Detail</a><form method="POST" action="{{ route('staff.tasks.review', $task) }}" onsubmit="return confirm('Ajukan tugas ini untuk peninjauan akhir?')">@csrf<button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Ajukan Peninjauan</button></form></div>
                        @elseif ((int) $task->staff_id === (int) auth()->id() && $task->status === 'in_review')
                            <div class="mt-4 flex flex-wrap gap-2 border-t pt-4"><a href="{{ route('staff.tasks.show', $task) }}" class="rounded-lg border border-gray-300 px-5 py-2.5 font-semibold text-gray-700 hover:bg-gray-50">Detail</a><form method="POST" action="{{ route('staff.tasks.complete', $task) }}" onsubmit="return confirm('Selesaikan tugas ini setelah peninjauan?')">@csrf<button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 font-semibold text-white hover:bg-emerald-700">Selesaikan</button></form></div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center"><h3 class="font-semibold">Belum ada tugas pada kategori Anda</h3><p class="mt-1 text-sm text-gray-500">Pengajuan baru yang sesuai kategori spesialisasi akan tampil di sini.</p></div>
                @endforelse
            </div>
        </section>

        <section>
            <div class="mb-4 flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold text-gray-900">Tugas selesai</h2><p class="mt-1 text-sm text-gray-500">Riwayat tugas selesai dalam kategori spesialisasi Anda.</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $completedTasks->count() }} tugas</span></div>
            <div class="space-y-3">
                @forelse ($completedTasks as $task)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold text-gray-900">{{ $task->title }}</h3><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Selesai</span></div><p class="mt-1 text-sm text-gray-500">{{ $task->project->title }} · Staff {{ $task->staff?->name ?? '—' }}</p></div><p class="text-sm text-gray-500">{{ $task->updated_at->format('d/m/Y') }}</p></article>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">Belum ada tugas selesai dalam kategori Anda.</div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
