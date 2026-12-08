<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Portal Admin</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 lg:col-span-3">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['Antrean admin', $pendingTasks, route('admin.tasks.index')], ['Sedang dikerjakan', $activeTasks, route('admin.tasks.index')], ['Sedang Diperiksa', $reviewTasks, route('admin.tasks.index')], ['Staff', $staffCount, route('admin.staff.index')], ['Customer', $customerCount, route('admin.tasks.index')], ['Proyek', $projectCount, route('admin.tasks.index')], ['Kategori layanan', $categoryCount, route('admin.categories.index')], ['Hari libur', $holidayCount, route('admin.holidays.index')]] as [$label, $value, $url])
                <a href="{{ $url }}" class="flex min-h-20 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 transition-colors hover:border-sky-300"><p class="text-xs font-medium text-slate-600">{{ $label }}</p><p class="text-xl font-semibold tabular-nums text-sky-700">{{ $value }}</p></a>
            @endforeach
        </div>
        <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><div><h2 class="font-bold text-slate-900">Ringkasan Staff</h2><p class="mt-1 text-xs text-slate-500">Jam efektif harian dan beban tugas aktif</p></div><a href="{{ route('admin.staff.index') }}" class="text-sm font-semibold text-sky-700 hover:underline">Kelola Staff</a></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[620px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Jam efektif / hari</th><th class="px-5 py-3">Tugas aktif</th><th class="px-5 py-3 text-right">Sisa antrean</th></tr></thead><tbody class="divide-y divide-slate-100">
                @forelse ($staffMembers as $member)
                    <tr><td class="px-5 py-4 font-semibold text-slate-800">{{ $member->name }}</td><td class="px-5 py-4"><div class="flex flex-wrap gap-1">@forelse ($member->categories as $category)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $category->name }}</span>@empty<span class="text-slate-400">Belum ada</span>@endforelse</div></td><td class="px-5 py-4 text-slate-700">{{ rtrim(rtrim(number_format((float) $member->daily_effective_hours, 2, '.', ''), '0'), '.') }} jam</td><td class="px-5 py-4 text-slate-700">{{ $member->active_tasks_count }}</td><td class="px-5 py-4 text-right font-semibold text-slate-800">{{ number_format((float) ($member->active_queue_hours ?? 0), 2, ',', '.') }} jam</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada Staff.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
            </main>
        </div>
    </div>
</x-app-layout>
