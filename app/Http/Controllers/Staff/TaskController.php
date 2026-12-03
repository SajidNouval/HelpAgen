<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $categoryId = $request->user()->category_id;
        $openTasks = Task::query()
            ->where('category_id', $categoryId)
            ->where('status', '!=', Task::STATUS_COMPLETED)
            ->with(['project.customer', 'category', 'staff'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $completedTasks = Task::query()
            ->where('category_id', $categoryId)
            ->where('status', Task::STATUS_COMPLETED)
            ->with(['project.customer', 'category', 'staff'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('staff.tasks.index', compact('openTasks', 'completedTasks'));
    }

    public function accept(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        $staff = $request->user();
        abort_unless($staff->category_id !== null && (int) $staff->category_id === (int) $task->category_id, 403);
        abort_unless($task->staff_id === null && $task->status === Task::STATUS_PENDING, 409, 'Tugas ini sudah diterima atau tidak lagi tersedia.');

        DB::table('task_claims')->insertOrIgnore([
            'task_id' => $task->id,
            'staff_id' => $staff->id,
            'requested_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u'),
        ]);

        // Let near-simultaneous staff claims reach the database before arbitration.
        usleep(250_000);

        $winnerId = DB::transaction(function () use ($task, $activityLogger): ?int {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);

            if ($lockedTask->staff_id !== null) {
                DB::table('task_claims')->where('task_id', $lockedTask->id)->delete();

                return (int) $lockedTask->staff_id;
            }

            if ($lockedTask->status !== Task::STATUS_PENDING) {
                DB::table('task_claims')->where('task_id', $lockedTask->id)->delete();

                return null;
            }

            $claims = DB::table('task_claims as claims')
                ->join('users', 'users.id', '=', 'claims.staff_id')
                ->where('claims.task_id', $lockedTask->id)
                ->where('users.role', 'staff')
                ->where('users.category_id', $lockedTask->category_id)
                ->orderBy('claims.requested_at')
                ->get(['claims.staff_id', 'claims.requested_at']);

            if ($claims->isEmpty()) {
                return null;
            }

            $firstMillisecond = CarbonImmutable::parse($claims->first()->requested_at, 'UTC')->format('Y-m-d H:i:s.v');
            $contenders = $claims->filter(fn ($claim) => CarbonImmutable::parse($claim->requested_at, 'UTC')->format('Y-m-d H:i:s.v') === $firstMillisecond);
            $contenderIds = $contenders->pluck('staff_id')->map(fn ($id) => (int) $id)->all();
            $loads = Task::query()
                ->whereIn('staff_id', $contenderIds)
                ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
                ->selectRaw('staff_id, SUM(remaining_hours) as active_hours')
                ->groupBy('staff_id')
                ->pluck('active_hours', 'staff_id');

            $winner = $contenders->sort(function ($left, $right) use ($loads): int {
                $loadComparison = (float) $loads->get($left->staff_id, 0) <=> (float) $loads->get($right->staff_id, 0);

                return $loadComparison !== 0
                    ? $loadComparison
                    : ((int) $left->staff_id <=> (int) $right->staff_id);
            })->first();

            $lockedTask->staff_id = $winner->staff_id;
            $lockedTask->save();
            $assignedStaff = User::query()->findOrFail($winner->staff_id);
            $activityLogger->record(
                $lockedTask,
                $assignedStaff,
                'staff_accepted',
                'Tugas diterima oleh '.$assignedStaff->name.'.',
            );
            DB::table('task_claims')->where('task_id', $lockedTask->id)->delete();

            return (int) $winner->staff_id;
        });

        if ($winnerId === (int) $staff->id) {
            return back()->with('success', 'Tugas berhasil Anda terima dan masuk ke antrean kerja Anda.');
        }

        if ($winnerId !== null) {
            $winner = User::query()->find($winnerId);

            return back()->with('info', 'Tugas diterima oleh '.($winner?->name ?? 'staff lain').'.');
        }

        return back()->withErrors(['task' => 'Tugas ini sudah tidak tersedia untuk diterima.']);
    }

    public function start(Request $request, Task $task): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_PENDING, 409, 'Tugas tidak lagi menunggu untuk dimulai.');
        abort_if($task->start_date && $task->start_date->isFuture(), 409, 'Tugas belum mencapai tanggal mulai estimasi.');
        abort_if(Task::query()->where('staff_id', $request->user()->id)->where('status', Task::STATUS_IN_PROGRESS)->exists(), 409, 'Ajukan peninjauan tugas yang sedang dikerjakan sebelum memulai antrean berikutnya.');

        DB::transaction(function () use ($request, $task): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 403);
            abort_unless($lockedTask->status === Task::STATUS_PENDING, 409);
            $lockedTask->update(['status' => Task::STATUS_IN_PROGRESS]);
            app(TaskActivityLogger::class)->record($lockedTask, $request->user(), 'work_started', 'Tugas mulai dikerjakan.');
        });

        return back()->with('success', 'Tugas berhasil dimulai.');
    }

    public function show(Request $request, Task $task): View
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 404);
        abort_if($task->status === Task::STATUS_PENDING, 404);

        $task->load(['project.customer', 'category', 'activityLogs.actor']);

        return view('staff.tasks.show', compact('task'));
    }

    public function storeActivityLog(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 404);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Catatan harian hanya dapat ditambahkan saat tugas sedang dikerjakan.');

        $validated = $request->validate([
            'happened_at' => ['required', 'date', 'before_or_equal:now'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'happened_at.required' => 'Tanggal dan waktu catatan wajib diisi.',
            'happened_at.date' => 'Tanggal dan waktu catatan tidak valid.',
            'happened_at.before_or_equal' => 'Waktu catatan tidak boleh melewati waktu sekarang.',
            'message.required' => 'Isi catatan perkembangan tugas.',
            'message.max' => 'Catatan maksimal 5.000 karakter.',
        ]);

        $happenedAt = CarbonImmutable::parse($validated['happened_at'], config('app.timezone'));

        DB::transaction(function () use ($request, $task, $activityLogger, $validated, $happenedAt): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 404);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);

            $activityLogger->record($lockedTask, $request->user(), 'daily_update', $validated['message'], $happenedAt);
        });

        return back()->with('success', 'Catatan harian berhasil disimpan dan akan terlihat pada tracking customer.');
    }

    public function submitForReview(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Hanya tugas yang sedang dikerjakan yang dapat diajukan untuk peninjauan.');

        DB::transaction(function () use ($request, $task, $activityLogger): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 403);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);
            $lockedTask->update([
                'remaining_hours' => 0,
                'status' => Task::STATUS_IN_REVIEW,
            ]);
            $activityLogger->record($lockedTask, $request->user(), 'review_requested', 'Staff mengajukan tugas untuk peninjauan akhir.');
        });

        return back()->with('success', 'Tugas berhasil diajukan untuk peninjauan akhir.');
    }

    public function complete(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_REVIEW, 409, 'Tugas harus diajukan untuk peninjauan sebelum diselesaikan.');

        DB::transaction(function () use ($request, $task, $activityLogger): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) auth()->id(), 403);
            abort_unless($lockedTask->status === Task::STATUS_IN_REVIEW, 409);
            $lockedTask->update([
                'remaining_hours' => 0,
                'status' => Task::STATUS_COMPLETED,
            ]);
            $activityLogger->record($lockedTask, $request->user(), 'completed', 'Peninjauan selesai dan tugas ditandai selesai.');

            $project = $lockedTask->project;
            if (! $project->tasks()->where('status', '!=', Task::STATUS_COMPLETED)->exists()) {
                $project->update(['status' => 'completed']);
            }
        });

        return back()->with('success', 'Peninjauan selesai dan tugas ditandai selesai.');
    }
}
