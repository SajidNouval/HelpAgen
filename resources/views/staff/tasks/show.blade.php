<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-sky-600">Portal Staff / Riwayat Log</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Riwayat Log</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $task->project->title }} · Customer {{ $task->project->customer->name }}</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('staff.partials.sidebar')
            <main class="min-w-0 space-y-6 lg:col-span-3">
        <a href="{{ route('staff.tasks.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">← Kembali ke daftar tugas</a>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $task->category->name }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $task->status_label }}</span>
                <span class="text-sm text-gray-500">Estimasi selesai {{ $task->estimated_end_date?->format('d/m/Y') ?? 'belum ditentukan' }}</span>
            </div>
            @if ($task->description)<p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $task->description }}</p>@endif
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-5"><h2 class="text-lg font-semibold text-gray-900">Riwayat aktivitas</h2><p class="mt-1 text-sm text-gray-500">Waktu ditampilkan dalam WIB.</p></div>
            <ol class="space-y-5">
                @forelse ($task->activityLogs as $activity)
                    <li class="relative border-l-2 border-indigo-100 pl-5">
                        <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-indigo-600"></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="font-semibold text-gray-900">{{ $activity->label }}</h3>
                            <time class="text-xs text-gray-500">{{ $activity->happened_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB</time>
                        </div>
                        <p class="mt-1 text-sm text-gray-700">{{ $activity->message }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $activity->actor?->name ?? 'Sistem' }}</p>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">Belum ada aktivitas untuk tugas ini.</li>
                @endforelse
            </ol>
        </section>
            </main>
        </div>
    </div>
</x-app-layout>
