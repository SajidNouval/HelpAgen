<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Tim</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Staff</h1></div></x-slot>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Tambah staff</h2>
            <form method="POST" action="{{ route('admin.staff.store') }}" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-5">@csrf
                <input name="name" value="{{ old('name') }}" required placeholder="Nama staff" class="rounded-lg border-gray-300">
                <input name="email" type="email" value="{{ old('email') }}" required placeholder="Email" class="rounded-lg border-gray-300">
                <input name="password" type="password" required placeholder="Kata sandi awal" class="rounded-lg border-gray-300">
                <select name="category_id" class="rounded-lg border-gray-300"><option value="">Pilih spesialisasi</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                <div class="flex gap-2"><input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="8" required aria-label="Jam efektif per hari" class="min-w-0 flex-1 rounded-lg border-gray-300"><button type="submit" class="rounded-lg bg-indigo-600 px-4 font-semibold text-white">Tambah</button></div>
            </form>
        </section>
        <section class="mt-6 space-y-4">
            @forelse ($staff as $member)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_auto]">
                        <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">@csrf @method('PUT')
                            <label class="text-xs font-medium text-gray-500">Nama<input name="name" value="{{ $member->name }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm"></label>
                            <label class="text-xs font-medium text-gray-500">Email<input name="email" type="email" value="{{ $member->email }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm"></label>
                            <label class="text-xs font-medium text-gray-500">Spesialisasi<select name="category_id" class="mt-1 w-full rounded-lg border-gray-300 text-sm"><option value="">Belum ditentukan</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) $member->category_id === (int) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label class="text-xs font-medium text-gray-500">Jam efektif / hari<input name="daily_effective_hours" type="number" min="0.25" max="24" step="0.25" value="{{ $member->daily_effective_hours }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm"></label>
                            <div class="flex items-end gap-2"><label class="min-w-0 flex-1 text-xs font-medium text-gray-500">Kata sandi baru<input name="password" type="password" placeholder="Opsional" class="mt-1 w-full rounded-lg border-gray-300 text-sm"></label><button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold">Simpan</button></div>
                        </form>
                        <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Hapus staff ini?')" class="xl:self-end">@csrf @method('DELETE')<button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-sm text-rose-700">Hapus Staff</button></form>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">{{ $member->assignedTasks()->whereIn('status', ['pending', 'in_progress'])->count() }} tugas aktif</p>
                </article>
            @empty <div class="rounded-2xl bg-white p-8 text-center text-gray-500">Belum ada staff.</div> @endforelse
        </section>
    </div>
</x-app-layout>