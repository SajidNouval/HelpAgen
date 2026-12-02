<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Portal Customer</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Pengajuan Saya</h1><p class="mt-1 text-sm text-gray-500">Ajukan pekerjaan baru atau perubahan pada proyek yang sudah ada.</p></div></x-slot>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ tab: 'new' }">
        <x-flash-messages />
        <div class="mb-6 flex flex-wrap gap-3" role="tablist" aria-label="Jenis pengajuan">
            <button type="button" role="tab" class="rounded-xl px-5 py-3 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2" :aria-selected="tab === 'new'" @click="tab = 'new'" :class="tab === 'new' ? 'bg-indigo-700 text-white shadow-sm ring-2 ring-indigo-700 ring-offset-2' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50'">A. Ajukan Proyek Baru</button>
            <button type="button" role="tab" class="rounded-xl px-5 py-3 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2" :aria-selected="tab === 'modification'" @click="tab = 'modification'" :class="tab === 'modification' ? 'bg-indigo-700 text-white shadow-sm ring-2 ring-indigo-700 ring-offset-2' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50'">B. Modifikasi / Chain Proyek</button>
        </div>
        <section x-show="tab === 'new'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="max-w-2xl"><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Proyek baru</p><h2 class="mt-1 text-xl font-bold">Ceritakan kebutuhan Anda</h2><p class="mt-1 text-sm text-gray-500">Pengajuan akan masuk ke admin untuk dipasangkan dengan staff spesialis kategori.</p></div>
            <form method="POST" action="{{ route('customer.requests.new-program') }}" class="mt-6 grid gap-5 md:grid-cols-2">@csrf
                <label class="text-sm font-medium text-gray-700">Kategori layanan
                    <select name="category_id" required class="mt-1 w-full rounded-lg border-gray-300"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-medium text-gray-700">Judul proyek / tugas<input name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Pemasangan WiFi kantor" class="mt-1 w-full rounded-lg border-gray-300"></label>
                <label class="text-sm font-medium text-gray-700 md:col-span-2">Deskripsi<textarea name="description" required rows="4" maxlength="10000" placeholder="Jelaskan kebutuhan proyek Anda..." class="mt-1 w-full rounded-lg border-gray-300">{{ old('description') }}</textarea></label>
                <fieldset class="md:col-span-2"><legend class="text-sm font-medium text-gray-700">Pilih klasifikasi</legend><div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50"><input type="radio" name="classification" value="minor" required @checked(old('classification', 'minor') === 'minor') class="mt-1 text-indigo-600"><span><strong class="block">Minor</strong><span class="text-sm text-gray-500">2 minggu · 80 jam efektif</span></span></label>
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50"><input type="radio" name="classification" value="major" required @checked(old('classification') === 'major') class="mt-1 text-indigo-600"><span><strong class="block">Major</strong><span class="text-sm text-gray-500">1,5 bulan · 240 jam efektif</span></span></label>
                </div></fieldset>
                <div class="md:col-span-2"><button type="submit" @disabled($categories->isEmpty()) class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-gray-300">Kirim Pengajuan</button></div>
            </form>
        </section>
        <section x-show="tab === 'modification'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="max-w-2xl"><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Modifikasi / chain</p><h2 class="mt-1 text-xl font-bold">Pilih proyek yang akan diubah</h2><p class="mt-1 text-sm text-gray-500">Kategori tugas modifikasi otomatis mengikuti kategori proyek yang dipilih.</p></div>
            @if ($projects->isEmpty())<div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Belum ada proyek yang benar-benar selesai dan bisa dimodifikasi. Anda dapat mengajukan modifikasi setelah seluruh tugas proyek selesai.</div>@else
                <form method="POST" action="{{ route('customer.requests.modification') }}" class="mt-6 grid gap-5 md:grid-cols-2">@csrf
                    <label class="text-sm font-medium text-gray-700 md:col-span-2">Proyek milik Anda
                        <select name="project_id" required class="mt-1 w-full rounded-lg border-gray-300"><option value="">Pilih proyek</option>@foreach ($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->title }} · {{ $project->category->name }} · {{ $project->status === 'active' ? 'Aktif' : 'Selesai' }}</option>@endforeach</select>
                    </label>
                    <label class="text-sm font-medium text-gray-700 md:col-span-2">Judul modifikasi<input name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Tambah ruang meeting" class="mt-1 w-full rounded-lg border-gray-300"></label>
                    <label class="text-sm font-medium text-gray-700 md:col-span-2">Deskripsi<textarea name="description" required rows="4" maxlength="10000" placeholder="Jelaskan perubahan yang dibutuhkan..." class="mt-1 w-full rounded-lg border-gray-300">{{ old('description') }}</textarea></label>
                    <fieldset class="md:col-span-2"><legend class="text-sm font-medium text-gray-700">Pilih klasifikasi</legend><div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer gap-3 rounded-xl border p-4 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50"><input type="radio" name="classification" value="minor" required @checked(old('classification', 'minor') === 'minor') class="mt-1 text-indigo-600"><span><strong class="block">Minor</strong><span class="text-sm text-gray-500">2 minggu · 80 jam efektif</span></span></label>
                        <label class="flex cursor-pointer gap-3 rounded-xl border p-4 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50"><input type="radio" name="classification" value="major" required @checked(old('classification') === 'major') class="mt-1 text-indigo-600"><span><strong class="block">Major</strong><span class="text-sm text-gray-500">1,5 bulan · 240 jam efektif</span></span></label>
                    </div></fieldset>
                    <div class="md:col-span-2"><button type="submit" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700">Kirim Pengajuan</button></div>
                </form>
            @endif
        </section>
        <section class="mt-10">
            <div class="mb-4 flex items-end justify-between"><div><p class="text-sm font-medium text-indigo-600">Pemantauan</p><h2 class="text-xl font-bold text-gray-900">Riwayat pengajuan</h2></div><span class="text-sm text-gray-500">{{ $tasks->count() }} tugas</span></div>
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-5 py-3">Pengajuan</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Klasifikasi</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Staff</th><th class="px-5 py-3">Estimasi selesai</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($tasks as $task)
                            <tr><td class="px-5 py-4"><p class="font-semibold text-gray-900">{{ $task->title }}</p><p class="mt-0.5 text-xs text-gray-500">{{ $task->type === 'new_program' ? 'Proyek baru' : 'Modifikasi' }} · {{ $task->project->title }}</p></td><td class="px-5 py-4">{{ $task->category->name }}</td><td class="px-5 py-4">{{ ucfirst($task->classification) }}</td>
                                <td class="px-5 py-4">@if ($task->status === 'completed')<span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Selesai</span>@elseif ($task->status === 'in_review')<span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Sedang Diperiksa</span>@elseif ($task->staff)<span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Dikerjakan oleh {{ $task->staff->name }}</span>@else<span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu Admin</span>@endif</td>
                                <td class="px-5 py-4 text-gray-700">{{ $task->staff?->name ?? 'Belum ditugaskan' }}</td><td class="px-5 py-4 text-gray-700">{{ $task->estimated_end_date?->format('d/m/Y') ?? 'Menunggu assignment' }}</td></tr>
                        @empty <tr><td colspan="6" class="px-5 py-12 text-center text-gray-500">Belum ada pengajuan. Gunakan salah satu formulir di atas untuk memulai.</td></tr> @endforelse
                    </tbody>
                </table></div>
            </div>
        </section>
    </div>
</x-app-layout>
