<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Portal Customer</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Form Pengajuan</h1></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            <aside class="border-b border-slate-200 pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6">
                <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
                <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu customer">
                    <a href="{{ route('customer.dashboard') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 hover:text-slate-950">Dashboard</a>
                    <a href="{{ route('customer.form') }}" aria-current="page" class="text-sm font-semibold uppercase tracking-wide text-sky-700">Layanan Pengembangan Aplikasi</a>
                    <a href="{{ route('module-documents.index') }}" class="text-sm font-semibold uppercase tracking-wide text-slate-500 hover:text-slate-950">Input Modul</a>
                </nav>
            </aside>
            @php
                $formStep = $errors->hasAny(['request_kind', 'requester_name', 'requester_email', 'requester_phone', 'requester_unit', 'application', 'category_id', 'module_document_id']) ? 1
                    : ($errors->hasAny(['title', 'classification', 'background', 'current_condition', 'expected_change', 'unit_benefit']) ? 2
                        : ($errors->hasAny(['priority', 'desired_completion_date', 'target_impact', 'urgent_reason']) ? 3
                            : ($errors->has('confirmation') ? 4 : 1)));
            @endphp
            <main class="min-w-0 lg:col-span-3" x-data="{
                step: @js($formStep),
                requestKind: @js(old('request_kind', 'regular')),
                application: @js((string) old('application', 'new')),
                categoryId: @js((string) old('category_id', '')),
                classification: @js(old('classification', 'minor')),
                estimates: @js($estimates),
                classificationHours: @js($classificationHours),
                formatDuration(value) {
                    const total = Number(value) || 0;
                    const days = Math.floor(total / 8);
                    const remainder = Math.round((total - days * 8) * 100) / 100;
                    const format = number => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(number);
                    if (days && remainder) return `${format(days)} hari kerja ${format(remainder)} jam`;
                    if (days) return `${format(days)} hari kerja`;
                    return `${format(remainder)} jam`;
                },
                classificationSummary(value) {
                    const hours = Number(value) || 0;
                    const formatted = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(hours);
                    return `${this.formatDuration(hours)} / ${formatted} jam`;
                },
                projects: @js($projects->mapWithKeys(fn($project) => [$project->id => ['category_id' => $project->category_id, 'category_name' => $project->category->name]])),
                next() { const panel = this.$refs.form.querySelector(`[data-step-panel='${this.step}']`); const fields = [...panel.querySelectorAll('input,select,textarea')].filter(field => !field.disabled && field.offsetParent !== null); for (const field of fields) { if (field.checkValidity && !field.checkValidity()) { field.reportValidity(); return; } } this.step = Math.min(4, this.step + 1); window.scrollTo({top: 0, behavior: 'smooth'}); },
                previous() { this.step = Math.max(1, this.step - 1); window.scrollTo({top: 0, behavior: 'smooth'}); },
                get selectedCategory() { return this.application === 'new' ? this.categoryId : (this.projects[this.application]?.category_id || ''); },
                estimateSummary() {
                    const estimate = this.estimates[this.selectedCategory]?.[this.classification];
                    if (!estimate) return '';
                    const min = Number(estimate.min_hours);
                    const max = Number(estimate.max_hours);
                    const format = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
                    const dates = !estimate.min_end_date
                        ? 'Belum ada staff kategori ini'
                        : (estimate.min_end_date === estimate.max_end_date || !estimate.max_end_date
                            ? estimate.min_end_date
                            : `${estimate.min_end_date} - ${estimate.max_end_date}`);
                    const hours = min === max ? `${format(min)}` : `${format(min)} - ${format(max)}`;
                    const duration = min === max
                        ? this.formatDuration(min)
                        : `${this.formatDuration(min)} - ${this.formatDuration(max)}`;
                    return `${dates}\nEstimasi ${duration}\nEstimasi ${hours} jam kerja`;
                }
            }">
                <div class="mb-5"><p class="text-sm font-medium text-sky-600">Pengajuan kebutuhan aplikasi</p><h2 class="mt-1 text-xl font-bold text-slate-900">Form Pengajuan</h2></div>
                <div class="mb-5 grid grid-cols-4 gap-2" aria-label="Tahapan form">
                    @foreach (['Identitas & aplikasi', 'Kebutuhan', 'Jadwal', 'Konfirmasi'] as $index => $label)
                        <button type="button" @click="if ({{ $index + 1 }} < step) step = {{ $index + 1 }}" class="rounded-xl border p-3 text-left text-xs font-semibold sm:text-sm" :class="step === {{ $index + 1 }} ? 'border-sky-500 bg-sky-50 text-sky-800' : (step > {{ $index + 1 }} ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-500')"><span class="block text-[10px] opacity-70">{{ $index + 1 }}/4</span>{{ $label }}</button>
                    @endforeach
                </div>
                @if ($errors->any())<div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">Periksa kembali isian form. {{ $errors->first() }}</div>@endif
                <form x-ref="form" method="POST" action="{{ route('customer.form.store') }}" novalidate x-on:submit="$el.querySelector('button[type=submit]').disabled = true" class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm sm:p-7">
                    @csrf<input type="hidden" name="_submission_token" value="{{ $submissionToken }}">
                    <section data-step-panel="1" x-show="step === 1" class="space-y-5">
                        <div><h3 class="text-lg font-bold text-slate-900">Identitas & aplikasi</h3><p class="mt-1 text-sm text-slate-500">Lengkapi kontak pemohon dan aplikasi yang membutuhkan perubahan.</p></div>
                        <fieldset><legend class="mb-2 text-sm font-semibold text-slate-700">Jenis kebutuhan</legend><div class="grid gap-3 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="request_kind" value="regular" x-model="requestKind" required><span><b class="block">Perubahan reguler</b><small class="text-slate-500">Kebutuhan perubahan terjadwal</small></span></label>
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 has-[:checked]:border-amber-400 has-[:checked]:bg-amber-50"><input type="radio" name="request_kind" value="urgent" x-model="requestKind" required><span><b class="block">Kebutuhan mendesak</b><small class="text-slate-500">Perlu penanganan lebih cepat</small></span></label>
                        </div></fieldset>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="text-sm font-medium text-slate-700">Nama pemohon<input name="requester_name" value="{{ old('requester_name', auth()->user()->name) }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300"></label>
                            <label class="text-sm font-medium text-slate-700">Email<input type="email" name="requester_email" value="{{ old('requester_email', auth()->user()->email) }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300"></label>
                            <label class="text-sm font-medium text-slate-700">No. HP<input name="requester_phone" value="{{ old('requester_phone') }}" required maxlength="30" class="mt-1 w-full rounded-xl border-slate-300"></label>
                            <label class="text-sm font-medium text-slate-700">Unit kerja<input name="requester_unit" value="{{ old('requester_unit', auth()->user()->name) }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300"></label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Aplikasi
                                <select name="application" x-model="application" x-on:change="categoryId = ''" required class="mt-1 w-full rounded-xl border-slate-300"><option value="new">Proyek baru</option>@foreach ($projects as $project)<option value="{{ $project->id }}">{{ $project->title }} — {{ $project->category->name }}</option>@endforeach</select>
                            </label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2" x-show="application === 'new'">Kategori
                                <select name="category_id" x-model="categoryId" :required="application === 'new'" :disabled="application !== 'new'" class="mt-1 w-full rounded-xl border-slate-300"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                            </label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2" x-show="application !== 'new'">Kategori aplikasi
                                <input type="text" :value="projects[application]?.category_name || ''" readonly class="mt-1 w-full rounded-xl border-slate-300 bg-slate-50 text-slate-500">
                            </label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Modul
                                <select name="module_document_id" class="mt-1 w-full rounded-xl border-slate-300"><option value="">Tidak ada</option>@foreach ($modules as $module)<option value="{{ $module->id }}" @selected(old('module_document_id') == $module->id)>{{ $module->title }}</option>@endforeach</select>
                            </label>
                        </div>
                    </section>
                    <section data-step-panel="2" x-show="step === 2" x-cloak class="space-y-5">
                        <div><h3 class="text-lg font-bold text-slate-900">Kebutuhan</h3><p class="mt-1 text-sm text-slate-500">Jelaskan perubahan yang dibutuhkan.</p></div>
                        <label class="block text-sm font-medium text-slate-700">Judul<input name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-300"></label>
                    <fieldset><legend class="mb-2 text-sm font-semibold text-slate-700">Klasifikasi</legend><div class="grid gap-3 sm:grid-cols-3"><label class="flex gap-3 rounded-xl border p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="minor" x-model="classification" required><span><b>Minor</b><small class="block text-slate-500" x-text="classificationSummary(classificationHours.minor)"></small></span></label><label class="flex gap-3 rounded-xl border p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="standar" x-model="classification" required><span><b>Standar</b><small class="block text-slate-500" x-text="classificationSummary(classificationHours.standar)"></small></span></label><label class="flex gap-3 rounded-xl border p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="besar" x-model="classification" required><span><b>Besar</b><small class="block text-slate-500" x-text="classificationSummary(classificationHours.besar)"></small></span></label></div></fieldset>
                        @foreach (['background' => 'Latar belakang', 'current_condition' => 'Kondisi saat ini', 'expected_change' => 'Perubahan yang diharapkan', 'unit_benefit' => 'Manfaat bagi unit kerja'] as $name => $label)
                            <label class="block text-sm font-medium text-slate-700">{{ $label }}<textarea name="{{ $name }}" required rows="3" maxlength="10000" class="mt-1 w-full rounded-xl border-slate-300">{{ old($name) }}</textarea></label>
                        @endforeach
                    </section>
                    <section data-step-panel="3" x-show="step === 3" x-cloak class="space-y-5">
                        <div><h3 class="text-lg font-bold text-slate-900">Jadwal</h3><p class="mt-1 text-sm text-slate-500">Tentukan tingkat kebutuhan dan target penyelesaian.</p></div>
                        <label class="block text-sm font-medium text-slate-700">Tingkat kebutuhan<select name="priority" required class="mt-1 w-full rounded-xl border-slate-300"><option value="low" @selected(old('priority', 'low') === 'low')>Reguler</option><option value="medium" @selected(old('priority') === 'medium')>Mendesak</option><option value="high" @selected(old('priority') === 'high')>Sangat mendesak</option></select></label>
                        <label class="block text-sm font-medium text-slate-700">Tanggal penyelesaian yang diharapkan<input type="date" name="desired_completion_date" value="{{ old('desired_completion_date') }}" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-xl border-slate-300"></label>
                        <div x-show="selectedCategory && estimates[selectedCategory]" class="rounded-xl border border-sky-200 bg-sky-50 p-4"><h4 class="font-semibold text-sky-800">Estimasi saat ini</h4><p class="mt-1 whitespace-pre-line text-sm text-slate-700" x-text="estimateSummary()"></p></div>
                        <label class="block text-sm font-medium text-slate-700">Dampak apabila target tidak terpenuhi<textarea name="target_impact" required rows="3" maxlength="10000" class="mt-1 w-full rounded-xl border-slate-300">{{ old('target_impact') }}</textarea></label>
                        <label x-show="requestKind === 'urgent'" class="block text-sm font-medium text-slate-700">Dasar kebutuhan mendesak<textarea name="urgent_reason" :required="requestKind === 'urgent'" rows="3" maxlength="10000" class="mt-1 w-full rounded-xl border-slate-300">{{ old('urgent_reason') }}</textarea></label>
                    </section>
                    <section data-step-panel="4" x-show="step === 4" x-cloak class="space-y-5">
                        <div><h3 class="text-lg font-bold text-slate-900">Konfirmasi</h3><p class="mt-1 text-sm text-slate-500">Pastikan informasi yang dimasukkan sudah benar.</p></div>
                        <label class="flex items-start gap-3 rounded-xl border border-sky-100 bg-sky-50 p-4 text-sm text-slate-700"><input type="checkbox" name="confirmation" value="1" required class="mt-1 rounded border-slate-300 text-sky-600"><span>Saya mengonfirmasi bahwa informasi pengajuan ini benar dan dapat digunakan untuk proses penanganan.</span></label>
                    </section>
                    <div class="mt-7 flex items-center justify-between border-t border-slate-100 pt-5"><button type="button" x-show="step > 1" x-on:click="previous()" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Kembali</button><span x-show="step === 1"></span><button type="button" x-show="step < 4" x-on:click="next()" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white">Lanjut</button><button type="submit" x-show="step === 4" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white">Kirim pengajuan</button></div>
                </form>
            </main>
        </div>
    </div>
</x-app-layout>
