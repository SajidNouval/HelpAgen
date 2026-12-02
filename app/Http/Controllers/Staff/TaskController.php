<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\Task;
use App\Models\WorkLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = Task::query()
            ->where('staff_id', $request->user()->id)
            ->with(['project.customer', 'category', 'workLogs' => fn ($query) => $query->latest()->limit(5)])
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->orderBy('start_date')
            ->get();

        return view('staff.tasks.index', compact('tasks'));
    }

    public function start(Request $request, Task $task): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_PENDING, 409, 'Tugas tidak lagi menunggu untuk dimulai.');
        abort_if($task->start_date && $task->start_date->isFuture(), 409, 'Tugas belum mencapai tanggal mulai estimasi.');
        abort_if(Task::query()->where('staff_id', $request->user()->id)->where('status', Task::STATUS_IN_PROGRESS)->exists(), 409, 'Selesaikan tugas yang sedang dikerjakan sebelum memulai antrean berikutnya.');

        $task->update(['status' => Task::STATUS_IN_PROGRESS]);

        return back()->with('success', 'Tugas berhasil dimulai.');
    }

    public function storeWorkLog(Request $request, Task $task): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Work log hanya dapat dicatat untuk tugas yang sedang dikerjakan.');

        $validated = $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'hours_spent' => ['required', 'numeric', 'gt:0', 'lte:24'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'work_date.required' => 'Tanggal kerja wajib diisi.',
            'work_date.before_or_equal' => 'Tanggal kerja tidak boleh melewati hari ini.',
            'hours_spent.required' => 'Jumlah jam kerja wajib diisi.',
            'hours_spent.gt' => 'Jumlah jam harus lebih dari 0.',
            'hours_spent.lte' => 'Jumlah jam maksimal 24 jam.',
        ]);

        DB::transaction(function () use ($request, $task, $validated): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 403);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);

            if ((float) $validated['hours_spent'] > (float) $lockedTask->remaining_hours) {
                throw ValidationException::withMessages([
                    'hours_spent' => 'Jam yang dicatat melebihi sisa jam tugas.',
                ]);
            }

            $workDate = CarbonImmutable::parse($validated['work_date']);
            if ($workDate->isWeekend() || Holiday::query()->whereDate('holiday_date', $validated['work_date'])->exists()) {
                throw ValidationException::withMessages(['work_date' => 'Work log hanya dapat dicatat pada hari kerja.']);
            }

            $loggedToday = WorkLog::query()
                ->where('staff_id', $request->user()->id)
                ->whereDate('work_date', $validated['work_date'])
                ->sum('hours_spent');
            $dailyLimit = (float) $request->user()->daily_effective_hours;

            if ((float) $loggedToday + (float) $validated['hours_spent'] > $dailyLimit) {
                throw ValidationException::withMessages([
                    'hours_spent' => "Total work log hari tersebut tidak boleh melebihi {$dailyLimit} jam efektif.",
                ]);
            }

            WorkLog::create([
                'task_id' => $lockedTask->id,
                'staff_id' => $request->user()->id,
                ...$validated,
            ]);
            $lockedTask->remaining_hours = max(0, (float) $lockedTask->remaining_hours - (float) $validated['hours_spent']);
            $lockedTask->save();
        });

        return back()->with('success', 'Work log berhasil disimpan dan sisa jam tugas diperbarui.');
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Mulai tugas sebelum menyelesaikannya.');

        DB::transaction(function () use ($task): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);
            $lockedTask->update([
                'status' => Task::STATUS_COMPLETED,
                'remaining_hours' => 0,
            ]);

            $project = $lockedTask->project;
            if (! $project->tasks()->where('status', '!=', Task::STATUS_COMPLETED)->exists()) {
                $project->update(['status' => 'completed']);
            }
        });

        return back()->with('success', 'Tugas berhasil diselesaikan.');
    }
}
