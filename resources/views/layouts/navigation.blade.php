<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="text-lg font-bold tracking-tight text-indigo-700">Helpagen</a>
                @if (Auth::user()->role !== 'admin')
                <div class="hidden sm:flex items-center gap-5 text-sm font-medium text-gray-600">
                    @if (Auth::user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
                        <a href="{{ route('admin.tasks.index') }}">Assign Tugas</a>
                        <a href="{{ route('admin.staff.index') }}">Staff</a>
                        <a href="{{ route('admin.categories.index') }}">Kategori</a>
                        <a href="{{ route('admin.holidays.index') }}">Holidays</a>
                        <a href="{{ route('admin.capacity.index') }}">Kapasitas</a>
                    @elseif (Auth::user()->role === 'staff')
                        <a href="{{ route('staff.dashboard') }}" class="hidden">Antrean Tugas</a>
                    @else
                        <a href="{{ route('customer.dashboard') }}" class="hidden">Pengajuan Saya</a>
                    @endif
                </div>
                @endif
            </div>
            <div class="hidden sm:flex items-center gap-4 text-sm">
                <span class="text-gray-500">{{ Auth::user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-100">Keluar</button>
                </form>
            </div>
            @if (Auth::user()->role !== 'admin')<button @click="open = ! open" class="sm:hidden p-2 text-gray-500">Menu</button>@endif
        </div>
        @if (Auth::user()->role !== 'admin')
        <div x-show="open" x-cloak class="sm:hidden border-t py-3 space-y-2">
            @if (Auth::user()->role === 'admin')
                <a class="block py-1" href="{{ route('admin.dashboard') }}">Ringkasan</a>
                <a class="block py-1" href="{{ route('admin.tasks.index') }}">Assign Tugas</a>
                <a class="block py-1" href="{{ route('admin.staff.index') }}">Staff</a>
                <a class="block py-1" href="{{ route('admin.categories.index') }}">Kategori</a>
                <a class="block py-1" href="{{ route('admin.holidays.index') }}">Holidays</a>
                <a class="block py-1" href="{{ route('admin.capacity.index') }}">Kapasitas</a>
            @elseif (Auth::user()->role === 'staff')
                <a class="block py-1" href="{{ route('staff.dashboard') }}">Antrean Tugas</a>
            @else
                <a class="block py-1" href="{{ route('customer.dashboard') }}">Pengajuan Saya</a>
            @endif
        </div>
        @endif
    </div>
</nav>
