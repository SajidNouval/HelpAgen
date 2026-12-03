<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-sky-600">Portal Customer</p><h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1><p class="mt-1 text-sm text-slate-500"></p></div></x-slot>
    <div class="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8" x-data="{ newRequestOpen: @js($errors->any() && ! $errors->has('project_id') && old('project_id') === null), modificationOpen: @js($errors->has('project_id') || old('project_id') !== null) }" x-on:keydown.escape.window="newRequestOpen = false; modificationOpen = false">
        <x-flash-messages />
        <div class="grid items-start gap-6 lg:grid-cols-4">
            <aside class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
                <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu pengajuan">
                    <button type="button" @click="newRequestOpen = true" class="text-left text-sm font-semibold uppercase tracking-wide text-slate-500 transition-colors hover:text-slate-950 focus:outline-none focus-visible:text-slate-950 focus-visible:underline">Ajukan Proyek Baru</button>
                    <button type="button" @click="modificationOpen = true" @disabled($projects->isEmpty()) class="text-left text-sm font-semibold uppercase tracking-wide text-slate-500 transition-colors hover:text-slate-950 focus:outline-none focus-visible:text-slate-950 focus-visible:underline disabled:cursor-not-allowed disabled:text-slate-300">Modifikasi Proyek</button>
                </nav>
            </aside>
            <div class="min-w-0 lg:col-span-3">
                <section x-cloak x-show="newRequestOpen" x-transition.opacity x-on:click.self="newRequestOpen = false" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="new-request-title">
                    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl" x-show="newRequestOpen" x-transition>
                        <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-sky-100 bg-white/95 p-5 backdrop-blur sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Proyek baru</p><h2 id="new-request-title" class="mt-1 text-xl font-bold text-slate-900">Ceritakan kebutuhan Anda</h2><p class="mt-1 text-sm text-slate-500">Pengajuan akan dipasangkan dengan staff spesialis kategori.</p></div><button type="button" @click="newRequestOpen = false" aria-label="Tutup formulir" class="rounded-xl p-2 text-slate-500 hover:bg-sky-50 hover:text-slate-800">&#10005;</button></header>
                        <form method="POST" action="{{ route('customer.requests.new-program') }}" class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6" x-data="{ categoryId: @js((string) old('category_id', '')), classification: @js(old('classification', 'minor')), estimates: @js($categoryEstimates) }">@csrf
                            @if ($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 sm:col-span-2">Periksa kembali data pengajuan Anda.</div>@endif
                            <label class="text-sm font-medium text-slate-700">Kategori layanan<select name="category_id" x-model="categoryId" required class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="text-sm font-medium text-slate-700">Judul proyek / tugas<input name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Pemasangan WiFi kantor" class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500"></label>
                            <label class="text-sm font-medium text-slate-700 sm:col-span-2">Deskripsi<textarea name="description" required rows="4" maxlength="10000" placeholder="Jelaskan kebutuhan proyek Anda..." class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500">{{ old('description') }}</textarea></label>
                            <fieldset class="sm:col-span-2"><legend class="text-sm font-medium text-slate-700">Pilih klasifikasi</legend><div class="mt-2 grid gap-3 sm:grid-cols-2"><label class="flex cursor-pointer gap-3 rounded-2xl border border-sky-100 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="minor" x-model="classification" required @checked(old('classification', 'minor') === 'minor') class="mt-1 text-sky-600"><span><strong class="block text-slate-800">Minor</strong><span class="text-sm text-slate-500">Estimasi awal 2 minggu</span></span></label><label class="flex cursor-pointer gap-3 rounded-2xl border border-sky-100 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="major" x-model="classification" required @checked(old('classification') === 'major') class="mt-1 text-sky-600"><span><strong class="block text-slate-800">Major</strong><span class="text-sm text-slate-500">Estimasi awal 1,5 bulan</span></span></label></div></fieldset>
                            <div x-cloak x-show="categoryId && estimates[categoryId]" class="rounded-2xl border border-sky-200 bg-sky-50 p-4 sm:col-span-2"><p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Estimasi terkini</p><p class="mt-2 text-sm text-slate-700">Beban antrean kategori: <strong class="text-slate-900" x-text="estimates[categoryId]?.[classification]?.hours"></strong></p><p class="mt-1 text-sm text-slate-700">Perkiraan selesai: <strong class="text-slate-900" x-text="estimates[categoryId]?.[classification]?.dates"></strong></p></div>
                            <div class="flex justify-end gap-3 border-t border-sky-100 pt-4 sm:col-span-2"><button type="button" @click="newRequestOpen = false" class="rounded-xl border border-sky-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-sky-50">Batal</button><button type="submit" @disabled($categories->isEmpty()) class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-700 disabled:cursor-not-allowed disabled:bg-slate-300">Kirim Pengajuan</button></div>
                        </form>
                    </div>
                </section>
                <section x-cloak x-show="modificationOpen" x-transition.opacity x-on:click.self="modificationOpen = false" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="modification-title">
                    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl" x-show="modificationOpen" x-transition>
                        <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-sky-100 bg-white/95 p-5 backdrop-blur sm:p-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Modifikasi / chain proyek</p><h2 id="modification-title" class="mt-1 text-xl font-bold text-slate-900">Pilih proyek yang akan diubah</h2><p class="mt-1 text-sm text-slate-500">Kategori otomatis mengikuti proyek yang dipilih.</p></div><button type="button" @click="modificationOpen = false" aria-label="Tutup formulir" class="rounded-xl p-2 text-slate-500 hover:bg-sky-50 hover:text-slate-800">&#10005;</button></header>
                        @if ($projects->isEmpty())<div class="m-6 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-900">Belum ada proyek yang benar-benar selesai dan bisa dimodifikasi. Ajukan modifikasi setelah seluruh tugas proyek selesai.</div>@else
                            <form method="POST" action="{{ route('customer.requests.modification') }}" class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6" x-data="{ categoryId: '', classification: @js(old('classification', 'minor')), estimates: @js($categoryEstimates) }">@csrf
                                @if ($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 sm:col-span-2">Periksa kembali data modifikasi Anda.</div>@endif
                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">Proyek milik Anda<select name="project_id" x-init="categoryId = $el.selectedOptions[0]?.dataset.categoryId || ''" x-on:change="categoryId = $event.target.selectedOptions[0]?.dataset.categoryId || ''" required class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500"><option value="">Pilih proyek</option>@foreach ($projects as $project)<option value="{{ $project->id }}" data-category-id="{{ $project->category_id }}" @selected(old('project_id') == $project->id)>{{ $project->title }} · {{ $project->category->name }} · Selesai</option>@endforeach</select></label>
                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">Judul modifikasi<input name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Tambah ruang meeting" class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500"></label>
                                <label class="text-sm font-medium text-slate-700 sm:col-span-2">Deskripsi<textarea name="description" required rows="4" maxlength="10000" placeholder="Jelaskan perubahan yang dibutuhkan..." class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500">{{ old('description') }}</textarea></label>
                                <fieldset class="sm:col-span-2"><legend class="text-sm font-medium text-slate-700">Pilih klasifikasi</legend><div class="mt-2 grid gap-3 sm:grid-cols-2"><label class="flex cursor-pointer gap-3 rounded-2xl border border-sky-100 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="minor" x-model="classification" required @checked(old('classification', 'minor') === 'minor') class="mt-1 text-sky-600"><span><strong class="block text-slate-800">Minor</strong><span class="text-sm text-slate-500">Estimasi awal 2 minggu</span></span></label><label class="flex cursor-pointer gap-3 rounded-2xl border border-sky-100 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50"><input type="radio" name="classification" value="major" x-model="classification" required @checked(old('classification') === 'major') class="mt-1 text-sky-600"><span><strong class="block text-slate-800">Major</strong><span class="text-sm text-slate-500">Estimasi awal 1,5 bulan</span></span></label></div></fieldset>
                                <div x-cloak x-show="categoryId && estimates[categoryId]" class="rounded-2xl border border-sky-200 bg-sky-50 p-4 sm:col-span-2"><p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Estimasi terkini</p><p class="mt-2 text-sm text-slate-700">Beban antrean kategori: <strong class="text-slate-900" x-text="estimates[categoryId]?.[classification]?.hours"></strong></p><p class="mt-1 text-sm text-slate-700">Perkiraan selesai: <strong class="text-slate-900" x-text="estimates[categoryId]?.[classification]?.dates"></strong></p></div>
                                <div class="flex justify-end gap-3 border-t border-sky-100 pt-4 sm:col-span-2"><button type="button" @click="modificationOpen = false" class="rounded-xl border border-sky-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-sky-50">Batal</button><button type="submit" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-700">Kirim Pengajuan</button></div>
                            </form>
                        @endif
                    </div>
                </section>
        <section class="min-w-0">
            <div class="mb-4 flex items-end justify-between"><div><p class="text-sm font-medium text-sky-600">Pemantauan</p><h2 class="text-xl font-bold text-slate-900">Riwayat pengajuan</h2></div><span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-medium text-sky-700">{{ $tasks->total() }} tugas</span></div>
            <form method="GET" action="{{ route('customer.dashboard') }}" class="mb-4 rounded-2xl border border-sky-100 bg-white p-4 shadow-sm">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1fr)_180px_180px_auto_auto] xl:items-end">
                    <label class="text-xs font-semibold text-slate-600">Cari pengajuan<input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Judul, deskripsi, kategori..." class="mt-1 w-full rounded-xl border-sky-200 text-sm focus:border-sky-500 focus:ring-sky-500"></label>
                    <label class="text-xs font-semibold text-slate-600">Status<select name="status" class="mt-1 w-full rounded-xl border-sky-200 text-sm focus:border-sky-500 focus:ring-sky-500"><option value="">Semua status</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu / Pending</option><option value="in_progress" @selected($filters['status'] === 'in_progress')>Sedang dikerjakan</option><option value="in_review" @selected($filters['status'] === 'in_review')>Sedang diperiksa</option><option value="completed" @selected($filters['status'] === 'completed')>Selesai</option></select></label>
                    <label class="text-xs font-semibold text-slate-600">Urutan<select name="sort" class="mt-1 w-full rounded-xl border-sky-200 text-sm focus:border-sky-500 focus:ring-sky-500"><option value="newest" @selected($filters['sort'] === 'newest')>Terbaru ke lama</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama ke terbaru</option></select></label>
                    <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Terapkan</button>
                    <a href="{{ route('customer.dashboard') }}" class="rounded-xl border border-sky-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-sky-50">Reset</a>
                </div>
            </form>
            <div class="overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                <div class="w-full"><table class="w-full min-w-0 table-fixed divide-y divide-sky-100 text-left text-xs sm:text-sm">
                    <thead class="bg-sky-50 text-[9px] uppercase tracking-wide text-slate-500 sm:text-xs"><tr><th class="w-[40%] px-2 py-3 sm:px-4">Pengajuan</th><th class="w-[25%] pl-5 pr-1 py-3 sm:pl-5 sm:pr-4">Status</th><th class="w-[25%] pl-5 pr-1 py-3 sm:pl-5 sm:pr-4">Estimasi selesai</th><th class="w-[10%] px-0.5 py-3 text-center sm:px-3">Detail</th><th class="w-[10%] px-0.5 py-3 text-center sm:px-3">Log</th></tr></thead>
                    <tbody class="divide-y divide-sky-50">
                        @forelse ($tasks as $task)
                            <tr x-data="{ detailOpen: false, trackingOpen: false }" x-on:keydown.escape.window="detailOpen = false; trackingOpen = false" class="transition hover:bg-sky-50/60"><td class="px-2 py-3 sm:px-4 sm:py-4"><p title="{{ $task->title }}" class="max-w-full truncate font-semibold text-slate-900">{{ $task->title }}</p><p title="{{ $task->project->title }}" class="mt-0.5 max-w-full truncate text-[10px] text-slate-500 sm:text-xs">{{ $task->type === 'new_program' ? 'Proyek baru' : 'Modifikasi' }} · {{ $task->project->title }}</p></td>
                                <td class="break-words pl-5 pr-0 py-3 sm:pl-5 sm:pr-4 sm:py-4">@if ($task->status === 'completed')<span class="rounded-full bg-emerald-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-emerald-700">Selesai</span>@elseif ($task->status === 'in_review')<span class="rounded-full bg-violet-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-violet-700">Sedang Diperiksa</span>@elseif ($task->staff)<span class="rounded-full bg-blue-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-blue-700">Progress</span>@else<span class="rounded-full bg-amber-50 px-1.5 py-1 text-[9px] sm:px-3 sm:text-xs font-semibold text-amber-800">Pending</span>@endif</td>
                                @php($estimate = $estimates[$task->id])
                                <td class="break-words pl-5 pr-0 py-3 align-top text-[10px] text-gray-700 sm:pl-5 sm:pr-4 sm:py-4 sm:text-sm">
                                    @if ($task->status === 'completed')
                                        <p class="font-semibold">Total pengerjaan: {{ number_format((float) ($task->actual_hours_display ?? $task->actual_hours ?? 0), 2, ',', '.') }} jam</p>
                                    @elseif ($task->status === 'in_review')
                                        <p class="text-xl font-semibold text-violet-700" title="Waktu pemeriksaan tidak ditentukan">~</p>
                                        <p class="mt-1 text-xs text-violet-700">Menunggu pemeriksaan</p>
                                    @else
                                        <p class="font-semibold">{{ number_format($estimate['min_hours'], 0, ',', '.') }}@if ($estimate['max_hours'] > $estimate['min_hours'])–{{ number_format($estimate['max_hours'], 0, ',', '.') }}@endif jam</p>
                                    @endif
                                    @if ($task->status !== 'in_review' && $estimate['min_end_date'])
                                        <p class="mt-1 text-xs text-gray-500">{{ $estimate['min_end_date']->format('d/m/Y') }}@if ($estimate['max_end_date'] && ! $estimate['max_end_date']->equalTo($estimate['min_end_date'])) – {{ $estimate['max_end_date']->format('d/m/Y') }}@endif</p>
                                    @elseif ($estimate['staff_count'] === 0)
                                        <p class="mt-1 text-xs text-amber-700">Belum ada staff untuk kategori ini</p>
                                    @endif
                                </td>
                                <td class="px-0 py-3 text-center align-top sm:px-3 sm:py-4">
                                    <button type="button" aria-label="Detail pengajuan" title="Detail pengajuan" x-on:click="detailOpen = true; $nextTick(() => $refs.detailClose.focus())" class="inline-flex h-7 translate-x-0.5 items-center justify-center rounded-md border border-sky-200 px-1.5 text-[9px] font-semibold text-sky-700 hover:bg-sky-50 sm:h-auto sm:rounded-lg sm:px-2.5 sm:py-2 sm:text-xs">Detail</button>
                                    <div x-cloak x-show="detailOpen" x-transition.opacity x-on:click.self="detailOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="request-detail-title-{{ $task->id }}">
                                        <section x-show="detailOpen" x-transition class="max-h-[88vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                                            <header class="sticky top-0 flex items-start justify-between gap-4 border-b border-sky-100 bg-white/95 p-5 backdrop-blur sm:p-6">
                                                <div class="min-w-0 text-left"><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Detail pengajuan</p><h2 id="request-detail-title-{{ $task->id }}" class="mt-1 break-words text-lg font-bold text-slate-900">{{ $task->title }}</h2></div>
                                                <button type="button" x-ref="detailClose" x-on:click="detailOpen = false" aria-label="Tutup detail pengajuan" class="shrink-0 rounded-lg p-2 text-slate-500 hover:bg-sky-50 hover:text-slate-800">&#10005;</button>
                                            </header>
                                            <div class="space-y-5 p-5 sm:p-6">
                                                <dl class="grid gap-4 sm:grid-cols-2"><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Pembuat</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $task->project->customer->name }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Staff</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $task->staff?->name ?? '-' }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Kategori</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $task->category->name }}</dd></div><div><dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Klasifikasi</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($task->classification) }}</dd></div></dl>
                                                
                                                <div class="text-left"><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deskripsi</h3><p class="mt-1 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700">{{ $task->description ?: 'Tidak ada deskripsi.' }}</p></div>
                                            </div>
                                        </section>
                                    </div>
                                </td>
                                <td class="px-0 py-3 text-center align-top sm:px-3 sm:py-4">
                                    <button type="button" aria-label="Lihat log" title="Lihat log" x-on:click="trackingOpen = true; $nextTick(() => $refs.trackingClose.focus())" class="inline-flex h-7 items-center justify-center rounded-md border border-sky-200 px-1.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-50 sm:h-auto sm:rounded-lg sm:px-2.5 sm:py-2 sm:text-xs">Log</button>
                                    <div x-cloak x-show="trackingOpen" x-transition.opacity x-on:click.self="trackingOpen = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="tracking-title-{{ $task->id }}">
                                        <section x-show="trackingOpen" x-transition class="max-h-[88vh] w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                                            <header class="flex items-start justify-between gap-4 border-b border-gray-200 p-5 sm:p-6">
                                                <div><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Tracking pekerjaan</p><h2 id="tracking-title-{{ $task->id }}" class="mt-1 text-lg font-bold text-slate-900">{{ $task->title }}</h2><p class="mt-1 text-sm text-slate-500">{{ $task->project->title }} · Staff {{ $task->staff?->name ?? 'Belum ditugaskan' }}</p></div>
                                                <button type="button" x-ref="trackingClose" x-on:click="trackingOpen = false" aria-label="Tutup tracking" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-800">✕</button>
                                            </header>
                                            <div class="max-h-[calc(88vh-6rem)] overflow-y-auto p-5 sm:p-6">
                                                <ol class="space-y-5">
                                                    @forelse ($task->activityLogs as $activity)
                                                        <li class="relative border-l-2 border-indigo-100 pl-5">
                                                    <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full {{ $activity->type === 'completed' ? 'bg-emerald-600' : 'bg-sky-600' }}"></span>
                                                            <div class="flex flex-wrap items-baseline justify-between gap-2"><h3 class="font-semibold text-gray-900">{{ $activity->label }}</h3><time class="text-xs text-gray-500">{{ $activity->happened_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB</time></div>
                                                            <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $activity->message }}</p><p class="mt-1 text-xs text-gray-500">{{ $activity->actor?->name ?? 'Sistem' }}</p>
                                                        </li>
                                                    @empty
                                                        <li class="text-sm text-gray-500">Belum ada aktivitas pada tugas ini.</li>
                                                    @endforelse
                                                </ol>
                                            </div>
                                        </section>
                                    </div>
                                </td>
                            </tr>
                        @empty <tr><td colspan="5" class="px-5 py-12 text-center text-gray-500">Belum ada pengajuan. Gunakan salah satu formulir di atas untuk memulai.</td></tr> @endforelse
                    </tbody>
                </table></div>
                <div class="flex flex-col gap-3 border-t border-sky-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500">Menampilkan {{ $tasks->firstItem() ?? 0 }}–{{ $tasks->lastItem() ?? 0 }} dari {{ $tasks->total() }} pengajuan</p>{{ $tasks->links() }}</div>
            </div>
        </section>
            </div>
        </div>
    </div>
</x-app-layout>
