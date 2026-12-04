<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-sky-600">Portal Staff</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('staff.partials.sidebar')

            <main class="min-w-0 lg:col-span-3">
                <div class="mb-5">
                    <p class="text-sm font-medium text-sky-600">Ringkasan</p>
                    <h2 class="text-xl font-bold text-slate-900">Halo, {{ auth()->user()->name }}</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="flex min-h-20 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5"><p class="text-xs font-medium text-slate-600">Tugas tersedia</p><p class="text-xl font-semibold tabular-nums text-sky-700">{{ $stats['available'] }}</p></article>
                    <article class="flex min-h-20 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5"><div><p class="text-xs font-medium text-slate-600">Antrean saya</p><p class="mt-0.5 text-[10px] text-slate-400">{{ number_format($stats['remaining_hours'], 0, ',', '.') }} jam tersisa</p></div><p class="text-xl font-semibold tabular-nums text-slate-900">{{ $stats['my_queue'] }}</p></article>
                    <article class="flex min-h-20 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5"><p class="text-xs font-medium text-slate-600">Menunggu peninjauan</p><p class="text-xl font-semibold tabular-nums text-violet-700">{{ $stats['in_review'] }}</p></article>
                    <article class="flex min-h-20 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5"><p class="text-xs font-medium text-slate-600">Tugas selesai</p><p class="text-xl font-semibold tabular-nums text-emerald-700">{{ $stats['completed'] }}</p></article>
                </div>
            </main>
        </div>
    </div>
</x-app-layout>
