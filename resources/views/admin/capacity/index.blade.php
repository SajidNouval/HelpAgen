<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Perencanaan</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kapasitas Staff · {{ $monthLabel }}</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 lg:col-span-3">
        <x-flash-messages />
        <div class="mb-6 rounded-2xl bg-slate-900 p-6 text-white"><p class="text-sm text-slate-300">Hari kerja nyata bulan ini setelah mengurangi weekend dan holidays</p><p class="mt-2 text-3xl font-bold">{{ $workingDays }} hari <span class="text-slate-400">× 8 jam</span> = {{ $monthlyHours }} jam / staff</p></div>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($staff as $member)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="font-semibold text-gray-900">{{ $member->name }}</h2><div class="mt-1 flex flex-wrap gap-1">@forelse ($member->categories as $category)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">{{ $category->name }}</span>@empty<span class="text-sm text-gray-500">Belum ada kategori</span>@endforelse</div></div><span class="shrink-0 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $member->daily_effective_hours }} jam / hari</span></div>
                    <div class="mt-5 flex items-end justify-between border-t pt-4"><div><p class="text-xs text-gray-500">Kapasitas efektif bulan ini</p><p class="text-2xl font-bold text-gray-900">{{ $monthlyHours }} jam</p></div><div class="text-right text-xs text-gray-500">{{ $member->assignedTasks()->whereIn('status', ['pending', 'in_progress'])->sum('remaining_hours') }} jam antrean</div></div>
                </article>
            @empty <div class="rounded-2xl bg-white p-8 text-gray-500">Belum ada staff.</div> @endforelse
        </div>
            </main>
        </div>
    </div>
</x-app-layout>
