<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-sky-600">Portal Staff</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Tugas</h1>

        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('staff.partials.sidebar')

            <main class="min-w-0 space-y-8 lg:col-span-3">
                <section>
                    <div class="mb-4 flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold text-slate-900">Tugas Masuk</h2><p class="mt-1 text-sm text-slate-500">Semua pengajuan pending pada kategori Anda.</p></div><span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $incomingTasks->count() }} tugas</span></div>
                    <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                        <div class="overflow-x-auto"><table class="w-full min-w-[960px] table-fixed divide-y divide-sky-100 text-left text-sm">
                            <thead class="bg-sky-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-[240px] px-3 py-3">Tugas</th><th class="w-28 px-3 py-3">Kategori</th><th class="w-36 px-3 py-3">Status</th><th class="w-32 px-3 py-3">Estimasi selesai</th><th class="w-[330px] px-3 py-3 text-right">Aksi</th></tr></thead>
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
                        </table></div>
                    </div>
                </section>

                <section>
                    <div class="mb-4 flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold text-slate-900">Tugas Staff</h2><p class="mt-1 text-sm text-slate-500">Tugas yang diterima atau di-assign kepada Anda, termasuk riwayat selesai.</p></div><span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $staffTasks->count() }} tugas</span></div>
                    <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                        <div class="overflow-x-auto"><table class="w-full min-w-[960px] table-fixed divide-y divide-sky-100 text-left text-sm">
                            <thead class="bg-sky-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-[240px] px-3 py-3">Tugas</th><th class="w-28 px-3 py-3">Kategori</th><th class="w-36 px-3 py-3">Status</th><th class="w-40 px-3 py-3">Estimasi / waktu</th><th class="w-[400px] px-3 py-3 text-right">Aksi</th></tr></thead>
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
                        </table></div>
                    </div>
                </section>
            </main>
        </div>
    </div>
</x-app-layout>
