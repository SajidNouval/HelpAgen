<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskActivityLogger;
use App\Services\WorkHourCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskAssignmentController extends Controller
{
    public function index(Request $request, WorkHourCalculator $calculator): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';

        $tasks = Task::query()
            ->with(['project.customer', 'category', 'module', 'moduleDocument', 'staff', 'activityLogs.actor'])
            ->when(in_array($status, [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS, Task::STATUS_IN_REVIEW, Task::STATUS_COMPLETED], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('tasks.title', 'like', '%'.$search.'%')
                        ->orWhere('tasks.description', 'like', '%'.$search.'%')
                        ->orWhereHas('project', fn ($project) => $project
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%'.$search.'%')))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('staff', fn ($staff) => $staff->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('created_at')->orderBy('id'), fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();
        $tasks->getCollection()->where('status', Task::STATUS_COMPLETED)
            ->each(fn (Task $task) => $task->setAttribute('actual_hours_display', $calculator->actualHoursForTask($task)));

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'staffByCategory' => Category::query()
                ->with(['staff' => fn ($query) => $query->orderBy('name')])
                ->get()
                ->mapWithKeys(fn (Category $category) => [$category->id => $category->staff]),
            'filters' => compact('search', 'status', 'sort'),
        ]);
    }

    public function preview(Request $request, Task $task, WorkHourCalculator $calculator): JsonResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'exists:users,id'],
            'classification' => ['nullable', Rule::in(['minor', 'standar', 'besar'])],
        ]);
        $staff = User::query()
            ->where('role', 'staff')
            ->whereHas('categories', fn ($query) => $query->where('categories.id', $task->category_id))
            ->findOrFail($validated['staff_id']);
        $classification = $validated['classification'] ?? $task->classification;
        $estimate = $calculator->calculateSchedule($staff, $classification);

        return response()->json([
            'start_date' => $estimate['start_date']->toDateString(),
            'estimated_end_date' => $estimate['estimated_end_date']->toDateString(),
            'estimated_hours' => $estimate['estimated_hours'],
        ]);
    }

    public function assign(Request $request, Task $task, TaskActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where('role', 'staff')],
            'classification' => ['required', Rule::in(['minor', 'standar', 'besar'])],
        ], [
            'staff_id.required' => 'Pilih staff untuk tugas ini.',
            'staff_id.exists' => 'Pilih staff dengan spesialisasi kategori yang sesuai.',
            'classification.required' => 'Pilih klasifikasi tugas.',
            'classification.in' => 'Pilih klasifikasi yang tersedia.',
        ]);

        DB::transaction(function () use ($task, $validated, $request, $activityLogger): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_if($lockedTask->staff_id !== null || $lockedTask->status !== Task::STATUS_PENDING, 409, 'Tugas ini sudah ditangani.');

            $staff = User::query()->where('role', 'staff')->lockForUpdate()->findOrFail($validated['staff_id']);
            abort_unless($staff->categories()->where('categories.id', $lockedTask->category_id)->exists(), 422, 'Staff tidak memiliki kategori yang sesuai.');

            $lockedTask->classification = $validated['classification'];
            $lockedTask->staff_id = $staff->id;
            $lockedTask->status = Task::STATUS_IN_PROGRESS;
            $lockedTask->save();
            DB::table('task_claims')->where('task_id', $lockedTask->id)->delete();
            $activityLogger->record(
                $lockedTask,
                $request->user(),
                'admin_assigned',
                'Tugas ditugaskan Admin kepada '.$staff->name.'.',
            );
            $activityLogger->record($lockedTask, $staff, 'work_started', 'Tugas langsung mulai dikerjakan setelah di-assign Admin.');
        });

        return back()->with('success', 'Tugas berhasil di-assign dan langsung mulai dikerjakan oleh staff.');
    }
}
