<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Pengaturan</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Jam Kerja</h1></div></x-slot>

    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid items-start gap-6 lg:grid-cols-4">
            @include('admin.partials.sidebar')
            <main class="min-w-0 space-y-6 lg:col-span-3">
                <x-flash-messages />
                <section class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-900">Estimasi klasifikasi tugas</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Atur total jam untuk setiap klasifikasi. Sistem menghitung 8 jam efektif per hari kerja, dalam rentang pukul 08.00–16.00. Contoh: 9 jam = 1 hari kerja 1 jam.</p>
                    <form method="POST" action="{{ route('admin.work-hours.update') }}" class="mt-6 space-y-5" x-data="{
                        durations: @js(old('durations', $durations)),
                        normalizeMinutes(key) {
                            const value = Number(this.durations[key].minutes) || 0;
                            if (value >= 60) {
                                this.durations[key].hours = (Number(this.durations[key].hours) || 0) + Math.floor(value / 60);
                                this.durations[key].minutes = value % 60;
                            }
                        },
                        duration(key) {
                            const totalMinutes = ((Number(this.durations[key].hours) || 0) * 60) + (Number(this.durations[key].minutes) || 0);
                            const days = Math.floor(totalMinutes / 480);
                            const rest = totalMinutes % 480;
                            const restHours = Math.floor(rest / 60);
                            const minutes = rest % 60;
                            const formatted = number => new Intl.NumberFormat('id-ID').format(number);
                            const parts = [];
                            if (days) parts.push(`${formatted(days)} hari kerja`);
                            if (restHours) parts.push(`${formatted(restHours)} jam`);
                            if (minutes) parts.push(`${formatted(minutes)} menit`);
                            return parts.join(' ') || '0 menit';
                        }
                    }">
                        @csrf @method('PUT')
                        @foreach ($classifications as $key => $label)
                            <label class="block rounded-xl border border-slate-200 p-4 sm:flex sm:items-center sm:justify-between sm:gap-6">
                                <span class="mb-3 block sm:mb-0"><b class="block text-sm font-semibold text-slate-800">{{ $label }}</b><small class="mt-1 block text-slate-500" x-text="duration('{{ $key }}')"></small></span>
                                <span class="flex items-center gap-2 sm:w-80"><input type="number" name="durations[{{ $key }}][hours]" x-model.number="durations.{{ $key }}.hours" min="0" max="10000" step="1" required aria-label="Jam {{ strtolower($label) }}" class="w-full rounded-lg border-slate-300"><span class="text-sm text-slate-500">jam</span><input type="number" name="durations[{{ $key }}][minutes]" x-model.number="durations.{{ $key }}.minutes" x-on:input="normalizeMinutes('{{ $key }}')" min="0" max="59" step="1" required aria-label="Menit {{ strtolower($label) }}" class="w-full rounded-lg border-slate-300"><span class="text-sm text-slate-500">menit</span></span>
                            </label>
                            @error('durations.'.$key.'.hours')<p class="-mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
                            @error('durations.'.$key.'.minutes')<p class="-mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
                        @endforeach
                        <div class="flex justify-end border-t border-slate-100 pt-5"><button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengaturan</button></div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</x-app-layout>
