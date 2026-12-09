<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskActivityLogger;
use App\Services\WorkHourCalculator;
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
        $staff = $request->user();
        $categoryIds = $staff->categories()->pluck('categories.id');
        $activeQueue = Task::query()
            ->where('staff_id', $staff->id)
            ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS]);

        return view('staff.dashboard', [
            'stats' => [
                'available' => Task::query()->whereIn('category_id', $categoryIds)->whereNull('staff_id')->where('status', Task::STATUS_PENDING)->count(),
                'my_queue' => (clone $activeQueue)->count(),
                'in_review' => Task::query()->where('staff_id', $staff->id)->where('status', Task::STATUS_IN_REVIEW)->count(),
                'completed' => Task::query()->where('staff_id', $staff->id)->where('status', Task::STATUS_COMPLETED)->count(),
                'remaining_hours' => (float) (clone $activeQueue)->sum('remaining_hours'),
            ],
        ]);
    }

    public function tasks(Request $request): View
    {
        $staff = $request->user();
        $categoryIds = $staff->categories()->pluck('categories.id');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $priority = in_array($request->query('priority'), ['low', 'medium', 'high'], true) ? $request->query('priority') : '';
        $requestKind = in_array($request->query('request_kind'), ['regular', 'urgent'], true) ? $request->query('request_kind') : '';
        $incomingTasks = Task::query()
            ->whereIn('category_id', $categoryIds)
            ->where('status', Task::STATUS_PENDING)
            ->with(['project.customer', 'category', 'module', 'moduleDocument', 'staff'])
            ->when($priority !== '', fn ($query) => $query->where('priority', $priority))
            ->when($requestKind !== '', fn ($query) => $query->where('request_kind', $requestKind))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('tasks.title', 'like', '%'.$search.'%')
                        ->orWhere('tasks.description', 'like', '%'.$search.'%')
                        ->orWhereHas('project', fn ($project) => $project
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%'.$search.'%')))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('created_at')->orderBy('id'), fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();

        return view('staff.tasks.index', [
            'incomingTasks' => $incomingTasks,
            'staffTasks' => collect(),
            'page' => 'tasks',
            'filters' => ['search' => $search, 'sort' => $sort, 'priority' => $priority, 'request_kind' => $requestKind, 'status' => 'pending'],
        ]);
    }

    public function progress(Request $request, WorkHourCalculator $calculator): View
    {
        $staff = $request->user();
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $status = $request->query('status');
        $statuses = [Task::STATUS_IN_PROGRESS, Task::STATUS_IN_REVIEW, Task::STATUS_COMPLETED];
        $priority = $request->query('priority');
        if (! in_array($priority, ['low', 'medium', 'high'], true) && str_starts_with((string) $status, 'priority_')) {
            $priority = substr((string) $status, strlen('priority_'));
            $status = null;
        }
        $priority = in_array($priority, ['low', 'medium', 'high'], true) ? $priority : '';
        $requestKind = in_array($request->query('request_kind'), ['regular', 'urgent'], true) ? $request->query('request_kind') : '';
        $staffTasks = Task::query()
            ->where('staff_id', $staff->id)
            ->with(['project.customer', 'category', 'module', 'moduleDocument', 'staff', 'activityLogs.actor'])
            ->when(in_array($status, $statuses, true), fn ($query) => $query->where('status', $status))
            ->when($priority !== '', fn ($query) => $query->where('priority', $priority))
            ->when($requestKind !== '', fn ($query) => $query->where('request_kind', $requestKind))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('tasks.title', 'like', '%'.$search.'%')
                        ->orWhere('tasks.description', 'like', '%'.$search.'%')
                        ->orWhereHas('project', fn ($project) => $project
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%'.$search.'%')))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('updated_at')->orderBy('id'), fn ($query) => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();

        $staffTasks->getCollection()->where('status', Task::STATUS_COMPLETED)
            ->each(fn (Task $task) => $task->setAttribute('actual_hours_display', $calculator->actualHoursForTask($task)));

        return view('staff.tasks.index', [
            'incomingTasks' => collect(),
            'staffTasks' => $staffTasks,
            'page' => 'progress',
            'filters' => ['search' => $search, 'sort' => $sort, 'status' => $status, 'priority' => $priority, 'request_kind' => $requestKind],
        ]);
    }

    public function accept(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        $staff = $request->user();
        abort_unless($staff->categories()->where('categories.id', $task->category_id)->exists(), 403);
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
                ->join('category_user as staff_categories', 'staff_categories.user_id', '=', 'users.id')
                ->where('claims.task_id', $lockedTask->id)
                ->where('users.role', 'staff')
                ->where('staff_categories.category_id', $lockedTask->category_id)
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

            $assignedStaff = User::query()->where('role', 'staff')->lockForUpdate()->findOrFail($winner->staff_id);
            $lockedTask->staff_id = $winner->staff_id;
            $lockedTask->status = Task::STATUS_IN_PROGRESS;
            $lockedTask->save();
            $activityLogger->record(
                $lockedTask,
                $assignedStaff,
                'staff_accepted',
                'Tugas diterima oleh '.$assignedStaff->name.' dan masuk ke antrean kerja staff.',
            );
            DB::table('task_claims')->where('task_id', $lockedTask->id)->delete();

            return (int) $winner->staff_id;
        });

        if ($winnerId === (int) $staff->id) {
            return back()->with('success', 'Tugas berhasil diterima dan masuk ke antrean kerja Anda.');
        }

        if ($winnerId !== null) {
            $winner = User::query()->find($winnerId);

            return back()->with('info', 'Tugas diterima oleh '.($winner?->name ?? 'staff lain').'.');
        }

        return back()->withErrors(['task' => 'Tugas ini sudah tidak tersedia untuk diterima.']);
    }

    public function show(Request $request, Task $task): View
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 404);
        abort_if($task->status === Task::STATUS_PENDING, 404);

        $task->load(['project.customer', 'category', 'activityLogs.actor']);

        return view('staff.tasks.show', compact('task'));
    }

    public function updatePriority(Request $request, Task $task): \Illuminate\Http\JsonResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 404);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Tingkat kebutuhan hanya dapat diubah saat tugas sedang dikerjakan.');

        $validated = $request->validate([
            'priority' => ['required', 'in:low,medium,high'],
        ], [
            'priority.required' => 'Pilih tingkat kebutuhan tugas.',
            'priority.in' => 'Tingkat kebutuhan tidak valid.',
        ]);

        DB::transaction(function () use ($request, $task, $validated): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 404);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);
            $lockedTask->update(['priority' => $validated['priority']]);
        });

        return response()->json(['priority' => $validated['priority']]);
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
        $assignedAt = $task->activityLogs()
            ->whereIn('type', ['admin_assigned', 'staff_accepted'])
            ->latest('happened_at')
            ->value('happened_at');
        if ($assignedAt && $happenedAt->lessThan(CarbonImmutable::parse($assignedAt, config('app.timezone')))) {
            throw ValidationException::withMessages([
                'happened_at' => 'Waktu catatan tidak boleh sebelum tugas ditugaskan atau diterima.',
            ]);
        }

        DB::transaction(function () use ($request, $task, $activityLogger, $validated, $happenedAt): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 404);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);
            $this->ensureTaskIsAtQueueHead($lockedTask);

            $activityLogger->startWorkIfNeeded($lockedTask, $request->user(), $happenedAt);
            $activityLogger->record($lockedTask, $request->user(), 'daily_update', $validated['message'], $happenedAt);
        });

        return back()->with('success', 'Catatan harian berhasil disimpan dan akan terlihat pada tracking customer.');
    }

    public function submitForReview(Request $request, Task $task, TaskActivityLogger $activityLogger, WorkHourCalculator $calculator): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_PROGRESS, 409, 'Hanya tugas yang sedang dikerjakan yang dapat diajukan untuk peninjauan.');

        DB::transaction(function () use ($request, $task, $activityLogger, $calculator): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) $request->user()->id, 403);
            abort_unless($lockedTask->status === Task::STATUS_IN_PROGRESS, 409);
            $this->ensureTaskIsAtQueueHead($lockedTask);
            $lockedTask->actual_hours = $calculator->actualHoursForTask($lockedTask, now(config('app.timezone')));
            $lockedTask->update([
                'actual_hours' => $lockedTask->actual_hours,
                'remaining_hours' => 0,
                'status' => Task::STATUS_IN_REVIEW,
            ]);
            $activityLogger->record($lockedTask, $request->user(), 'review_requested', 'Staff mengajukan tugas untuk peninjauan akhir.');
            $calculator->rescheduleStaffQueue($request->user());
        });

        return back()->with('success', 'Tugas berhasil diajukan untuk peninjauan akhir.');
    }

    private function ensureTaskIsAtQueueHead(Task $task): void
    {
        if (! $task->start_date) {
            return;
        }

        $hasEarlierTask = Task::query()
            ->where('staff_id', $task->staff_id)
            ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
            ->where('id', '!=', $task->id)
            ->where(function ($query) use ($task): void {
                $query->where('start_date', '<', $task->start_date->toDateString())
                    ->orWhere(function ($sameDay) use ($task): void {
                        $sameDay->whereDate('start_date', $task->start_date->toDateString())
                            ->where('id', '<', $task->id);
                    });
            })
            ->exists();

        abort_if($hasEarlierTask, 409, 'Tugas masih menunggu antrean tugas sebelumnya.');
    }

    public function complete(Request $request, Task $task, TaskActivityLogger $activityLogger, WorkHourCalculator $calculator): RedirectResponse
    {
        abort_unless((int) $task->staff_id === (int) $request->user()->id, 403);
        abort_unless($task->status === Task::STATUS_IN_REVIEW, 409, 'Tugas harus diajukan untuk peninjauan sebelum diselesaikan.');

        DB::transaction(function () use ($request, $task, $activityLogger, $calculator): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless((int) $lockedTask->staff_id === (int) auth()->id(), 403);
            abort_unless($lockedTask->status === Task::STATUS_IN_REVIEW, 409);
            $actualHours = $calculator->actualHoursForTask($lockedTask, now(config('app.timezone')));
            $lockedTask->update([
                'actual_hours' => $actualHours,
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
