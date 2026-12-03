<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Helpagen / Admin</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Ringkasan Admin</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 lg:col-span-3">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['Antrean admin', $pendingTasks, route('admin.tasks.index')], ['Sedang dikerjakan', $activeTasks, route('admin.tasks.index')], ['Sedang Diperiksa', $reviewTasks, route('admin.tasks.index')], ['Staff', $staffCount, route('admin.staff.index')], ['Customer', $customerCount, route('admin.tasks.index')], ['Proyek', $projectCount, route('admin.tasks.index')], ['Kategori layanan', $categoryCount, route('admin.categories.index')], ['Hari libur', $holidayCount, route('admin.holidays.index')]] as [$label, $value, $url])
                <a href="{{ $url }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm hover:border-indigo-300"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-gray-900">{{ $value }}</p></a>
            @endforeach
        </div>
        <section class="mt-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div><h2 class="text-lg font-semibold text-gray-900">Peninjauan akhir</h2><p class="mt-1 text-sm text-gray-500">Tugas yang menunggu penyelesaian dari Staff.</p></div>
                <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">{{ $reviewTasks }} Sedang Diperiksa</span>
            </div>
            <div class="mt-4 divide-y divide-gray-100">
                @forelse ($reviewTasksList as $task)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div><p class="font-medium text-gray-900">{{ $task->title }}</p><p class="text-sm text-gray-500">{{ $task->project->title }} · {{ $task->project->customer->name }} · Staff {{ $task->staff?->name ?? '—' }}</p></div>
                        <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Sedang Diperiksa</span>
                    </div>
                @empty
                    <p class="pt-4 text-sm text-gray-500">Tidak ada tugas yang menunggu peninjauan.</p>
                @endforelse
            </div>
        </section>
        <div class="mt-8 rounded-2xl bg-indigo-700 p-6 text-white"><h2 class="text-lg font-semibold">Kelola operasional</h2><p class="mt-1 text-sm text-indigo-100">Tinjau tiket baru, cocokkan kategori dengan spesialisasi staff, lalu tetapkan estimasi jadwal.</p><a href="{{ route('admin.tasks.index') }}" class="mt-4 inline-flex rounded-lg bg-white px-4 py-2 text-sm font-semibold text-indigo-700">Buka antrean tugas</a></div>
            </main>
        </div>
    </div>
</x-app-layout>
