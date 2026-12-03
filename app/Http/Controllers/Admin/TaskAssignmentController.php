<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
    public function index(): View
    {
        return view('admin.tasks.index', [
            'openTasks' => Task::query()
                ->where('status', '!=', Task::STATUS_COMPLETED)
                ->with(['project.customer', 'category', 'staff'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(),
            'completedTasks' => Task::query()
                ->where('status', Task::STATUS_COMPLETED)
                ->with(['project.customer', 'category', 'staff'])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get(),
            'staffByCategory' => User::query()
                ->where('role', 'staff')
                ->with('category')
                ->orderBy('name')
                ->get()
                ->groupBy('category_id'),
        ]);
    }

    public function preview(Request $request, Task $task, WorkHourCalculator $calculator): JsonResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'exists:users,id'],
            'classification' => ['nullable', Rule::in(['minor', 'major'])],
        ]);
        $staff = User::query()
            ->where('role', 'staff')
            ->where('category_id', $task->category_id)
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
            'staff_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', 'staff')
                ->where('category_id', $task->category_id))],
            'classification' => ['required', Rule::in(['minor', 'major'])],
        ], [
            'staff_id.required' => 'Pilih staff untuk tugas ini.',
            'staff_id.exists' => 'Pilih staff dengan spesialisasi kategori yang sesuai.',
            'classification.required' => 'Pilih klasifikasi tugas.',
            'classification.in' => 'Klasifikasi harus Minor atau Major.',
        ]);

        DB::transaction(function () use ($task, $validated, $request, $activityLogger): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_if($lockedTask->staff_id !== null || $lockedTask->status !== Task::STATUS_PENDING, 409, 'Tugas ini sudah ditangani.');

            $staff = User::query()->where('role', 'staff')->findOrFail($validated['staff_id']);
            abort_unless((int) $staff->category_id === (int) $lockedTask->category_id, 422, 'Kategori spesialisasi staff tidak sesuai.');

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
