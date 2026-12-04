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
            </main>
        </div>
    </div>
</x-app-layout>
