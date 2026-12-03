<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-indigo-600">Portal Staff / Detail Tugas</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $task->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $task->project->title }} · Customer {{ $task->project->customer->name }}</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <a href="{{ route('staff.dashboard') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Kembali ke daftar tugas</a>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $task->category->name }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $task->status_label }}</span>
                <span class="text-sm text-gray-500">Estimasi selesai {{ $task->estimated_end_date?->format('d/m/Y') ?? 'belum ditentukan' }}</span>
            </div>
            @if ($task->description)<p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $task->description }}</p>@endif
        </section>

        @if ($task->status === 'in_progress')
            <section class="rounded-2xl border border-indigo-100 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Tulis log harian</h2>
                <p class="mt-1 text-sm text-gray-500">Catatan akan tampil pada tracking tugas Customer beserta tanggal dan waktunya.</p>
                <form method="POST" action="{{ route('staff.tasks.activity-logs.store', $task) }}" class="mt-5 space-y-4">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700">Tanggal dan waktu
                        <input type="datetime-local" name="happened_at" value="{{ old('happened_at', now(config('app.timezone'))->format('Y-m-d\TH:i')) }}" max="{{ now(config('app.timezone'))->format('Y-m-d\TH:i') }}" required class="mt-1 w-full rounded-lg border-gray-300">
                    </label>
                    <label class="block text-sm font-medium text-gray-700">Catatan pekerjaan
                        <textarea name="message" rows="4" maxlength="5000" required placeholder="Tuliskan pekerjaan yang dilakukan atau perkembangan hari ini..." class="mt-1 w-full rounded-lg border-gray-300">{{ old('message') }}</textarea>
                    </label>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Simpan Log Harian</button>
                </form>
            </section>
        @endif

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
    </div>
</x-app-layout>
