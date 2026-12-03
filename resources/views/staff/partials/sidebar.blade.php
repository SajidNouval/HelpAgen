<aside class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm sm:p-6">
    <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
    <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu Staff">
        <a href="{{ route('staff.dashboard') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('staff.dashboard'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('staff.dashboard')])>Dashboard</a>
        <a href="{{ route('staff.tasks.index') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('staff.tasks.*'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('staff.tasks.*')])>Tugas</a>
    </nav>
</aside>
