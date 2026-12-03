<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-sky-600">Portal Staff</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan tugas dan antrean kerja Anda.</p>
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
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Tugas tersedia</p><p class="mt-2 text-3xl font-bold text-sky-700">{{ $stats['available'] }}</p><p class="mt-1 text-xs text-slate-500">Sesuai kategori Anda</p></article>
                    <article class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Antrean saya</p><p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['my_queue'] }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($stats['remaining_hours'], 0, ',', '.') }} jam tersisa</p></article>
                    <article class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Menunggu peninjauan</p><p class="mt-2 text-3xl font-bold text-violet-700">{{ $stats['in_review'] }}</p><p class="mt-1 text-xs text-slate-500">Perlu diselesaikan setelah diperiksa</p></article>
                    <article class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Tugas selesai</p><p class="mt-2 text-3xl font-bold text-emerald-700">{{ $stats['completed'] }}</p><p class="mt-1 text-xs text-slate-500">Tugas yang Anda tangani</p></article>
                </div>
                <div class="mt-6 rounded-2xl border border-sky-100 bg-sky-50/70 p-5"><h3 class="font-semibold text-slate-900">Lihat antrean tugas</h3><p class="mt-1 text-sm text-slate-600">Buka daftar tugas untuk menerima pekerjaan baru, memulai tugas, atau memperbarui log.</p><a href="{{ route('staff.tasks.index') }}" class="mt-4 inline-flex rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Buka Tugas</a></div>
            </main>
        </div>
    </div>
</x-app-layout>
