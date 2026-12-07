<div x-cloak x-show="logOpen" x-transition.opacity x-on:click.self="logOpen = false" class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="staff-task-log-title-{{ $task->id }}">
    <section x-show="logOpen" x-transition class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-sky-100 p-5 sm:p-6">
            <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-wide text-sky-600">Log pekerjaan</p><h2 id="staff-task-log-title-{{ $task->id }}" class="mt-1 break-words text-lg font-bold text-slate-900">{{ $task->title }}</h2><p class="mt-1 text-sm text-slate-500"></p></div>
            
        </header>
        <div class="grid min-h-0 flex-1 overflow-y-auto md:grid-cols-2 md:overflow-hidden">
            <section class="border-b border-sky-100 md:min-h-0 md:border-b-0 md:border-r">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-50 px-5 py-3"><h3 class="text-sm font-semibold text-slate-800">Log Task</h3><span x-data="{ priority: @js($task->priority ?? 'low') }" x-on:task-priority-updated.window="if ($event.detail.taskId === {{ $task->id }}) priority = $event.detail.priority" class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">Tingkat kebutuhan <span x-text="{low: 'Reguler', medium: 'Mendesak', high: 'Sangat mendesak'}[priority]">Reguler</span></span></div>
                <div class="max-h-[34vh] space-y-3 overflow-y-auto p-5 md:max-h-[calc(90vh-9rem)]">
                    @forelse ($task->activityLogs->where('type', 'daily_update')->sortByDesc('happened_at') as $activity)
                        <article class="rounded-xl border border-sky-100 bg-sky-50/50 p-3"><div class="flex flex-wrap items-center justify-between gap-2"><span class="text-xs font-semibold text-sky-700">{{ $activity->actor?->name ?? 'Staff' }}</span><time class="text-xs text-slate-500">{{ $activity->happened_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB</time></div><p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700">{{ $activity->message }}</p></article>
                    @empty
                        <p class="rounded-xl border border-dashed border-sky-200 p-4 text-sm text-slate-500">Belum ada log untuk tugas ini.</p>
                    @endforelse
                </div>
            </section>
            <form method="POST" action="{{ route('staff.tasks.activity-logs.store', $task) }}" class="space-y-4 p-5 sm:p-6 md:min-h-0 md:overflow-y-auto" x-data="{ priority: @js($task->priority ?? 'low'), prioritySaving: false, priorityMessage: '', async updatePriority(value) { this.prioritySaving = true; this.priorityMessage = 'Menyimpan...'; try { const response = await fetch('{{ route('staff.tasks.priority.update', $task) }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify({ priority: value }) }); if (!response.ok) throw new Error('Tingkat kebutuhan gagal disimpan.'); window.dispatchEvent(new CustomEvent('task-priority-updated', { detail: { taskId: {{ $task->id }}, priority: value } })); this.priorityMessage = 'Tingkat kebutuhan tersimpan'; } catch (error) { this.priorityMessage = error.message; } finally { this.prioritySaving = false; } } }">
                @csrf
                <input type="hidden" name="_log_task_id" value="{{ $task->id }}">
                @if ($errors->any() && (string) old('_log_task_id') === (string) $task->id)<div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">Periksa kembali tanggal dan isi log Anda.</div>@endif
                
                <label class="block text-sm font-medium text-slate-700">Tanggal dan waktu
                    <input type="datetime-local" name="happened_at" value="{{ old('_log_task_id') == $task->id ? old('happened_at') : now(config('app.timezone'))->format('Y-m-d\TH:i') }}" max="{{ now(config('app.timezone'))->format('Y-m-d\TH:i') }}" required class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500">
                </label>
                <label class="block text-sm font-medium text-slate-700">Tingkat kebutuhan
                    <select name="priority" x-model="priority" x-on:change="updatePriority($event.target.value)" x-bind:disabled="prioritySaving" class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500"><option value="low">Reguler</option><option value="medium">Mendesak</option><option value="high">Sangat mendesak</option></select><span x-show="priorityMessage" x-text="priorityMessage" class="mt-1 block text-xs text-slate-500"></span>
                </label>
                <label class="block text-sm font-medium text-slate-700">
                    <textarea x-ref="logInput" name="message" rows="7" maxlength="5000" required placeholder="Tuliskan pekerjaan yang dilakukan atau perkembangan terbaru..." class="mt-1 w-full rounded-xl border-sky-200 focus:border-sky-500 focus:ring-sky-500">{{ old('_log_task_id') == $task->id ? old('message') : '' }}</textarea>
                </label>
                <div class="flex justify-end gap-3 border-t border-sky-100 pt-4"><button type="button" x-on:click="logOpen = false" class="rounded-xl border border-sky-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-sky-50">Batal</button><button type="submit" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-700">Simpan Log</button></div>
            </form>
        </div>
    </section>
</div>
