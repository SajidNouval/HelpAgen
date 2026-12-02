<x-app-layout>
    <x-slot name="header"><div><p class="text-sm font-medium text-indigo-600">Admin / Data Layanan</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Kelola Kategori</h1></div></x-slot>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-messages />
        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Tambah kategori</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 grid gap-4 md:grid-cols-[1fr_2fr_auto]">@csrf
                <input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Contoh: WiFi" class="rounded-lg border-gray-300">
                <input name="description" value="{{ old('description') }}" placeholder="Deskripsi layanan" class="rounded-lg border-gray-300">
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white hover:bg-indigo-700">Tambah</button>
            </form>
        </section>
        <section class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b px-6 py-4"><h2 class="font-semibold">Kategori layanan ({{ $categories->count() }})</h2></div>
            <div class="divide-y divide-gray-100">
                @forelse ($categories as $category)
                    <div class="grid gap-3 p-5 md:grid-cols-[minmax(0,1fr)_auto]">
                        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-3 sm:grid-cols-[1fr_2fr_auto]">@csrf @method('PUT')
                            <input name="name" value="{{ $category->name }}" required class="rounded-lg border-gray-300">
                            <input name="description" value="{{ $category->description }}" class="rounded-lg border-gray-300">
                            <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium">Simpan</button>
                        </form>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-sm font-medium text-rose-700">Hapus</button></form>
                    </div>
                @empty <p class="p-6 text-sm text-gray-500">Belum ada kategori.</p> @endforelse
            </div>
        </section>
    </div>
</x-app-layout>