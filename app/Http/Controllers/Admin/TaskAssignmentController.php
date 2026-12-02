<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\Task;
use App\Models\User;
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
            'tasks' => Task::query()
                ->whereNull('staff_id')
                ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
                ->with(['project.customer', 'category'])
                ->orderBy('created_at')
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
        $validated = $request->validate(['staff_id' => ['required', 'exists:users,id']]);
        $staff = User::query()
            ->where('role', 'staff')
            ->where('category_id', $task->category_id)
            ->findOrFail($validated['staff_id']);

        $estimate = $calculator->calculateSchedule($staff, $task->classification);

        return response()->json([
            'start_date' => $estimate['start_date']->toDateString(),
            'estimated_end_date' => $estimate['estimated_end_date']->toDateString(),
        ]);
    }

    public function assign(Request $request, Task $task, WorkHourCalculator $calculator): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', 'staff')
                ->where('category_id', $task->category_id))],
        ], ['staff_id.exists' => 'Pilih staff dengan spesialisasi kategori yang sesuai.']);

        DB::transaction(function () use ($task, $validated, $calculator): void {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            abort_if($lockedTask->staff_id !== null || $lockedTask->status === Task::STATUS_COMPLETED, 409, 'Tugas ini sudah ditangani.');

            $staff = User::query()->where('role', 'staff')->findOrFail($validated['staff_id']);
            abort_unless((int) $staff->category_id === (int) $lockedTask->category_id, 422, 'Kategori spesialisasi staff tidak sesuai.');

            $estimate = $calculator->calculateSchedule($staff, $lockedTask->classification);
            $lockedTask->update([
                'staff_id' => $staff->id,
                'start_date' => $estimate['start_date']->toDateString(),
                'estimated_end_date' => $estimate['estimated_end_date']->toDateString(),
            ]);
        });

        return back()->with('success', 'Tugas berhasil diberikan kepada staff dengan estimasi tanggal selesai.');
    }
}