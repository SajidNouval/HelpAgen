<aside class="border-b border-slate-200 pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6">
    <h2 class="text-xs font-bold tracking-[0.16em] text-slate-400">MENU</h2>
    <nav class="mt-4 flex flex-col items-start gap-4" aria-label="Menu Staff">
        <a href="{{ route('staff.dashboard') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('staff.dashboard'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('staff.dashboard')])>Dashboard</a>
        <a href="{{ route('staff.tasks.index') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('staff.tasks.index'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('staff.tasks.index')])>TASK</a>
        <a href="{{ route('staff.progress.index') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('staff.progress.*'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('staff.progress.*')])>PROGRESS</a>
        <a href="{{ route('module-documents.index') }}" @class(['text-sm font-semibold uppercase tracking-wide transition-colors focus:outline-none focus-visible:underline', 'text-slate-950' => request()->routeIs('module-documents.*'), 'text-slate-500 hover:text-slate-950' => ! request()->routeIs('module-documents.*')])>Input Modul</a>
    </nav>
</aside>
