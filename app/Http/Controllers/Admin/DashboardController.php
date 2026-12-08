<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'pendingTasks' => Task::query()->whereNull('staff_id')->where('status', Task::STATUS_PENDING)->count(),
            'activeTasks' => Task::query()->where('status', Task::STATUS_IN_PROGRESS)->count(),
            'reviewTasks' => Task::query()->where('status', Task::STATUS_IN_REVIEW)->count(),
            'reviewTasksList' => Task::query()
                ->where('status', Task::STATUS_IN_REVIEW)
                ->with(['project.customer', 'staff'])
                ->latest()
                ->limit(5)
                ->get(),
            'staffCount' => User::query()->where('role', 'staff')->count(),
            'staffMembers' => User::query()
                ->where('role', 'staff')
                ->with('categories')
                ->withCount(['assignedTasks as active_tasks_count' => fn ($query) => $query->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])])
                ->withSum(['assignedTasks as active_queue_hours' => fn ($query) => $query->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])], 'remaining_hours')
                ->orderBy('name')
                ->get(),
            'customerCount' => User::query()->where('role', 'customer')->count(),
            'projectCount' => Project::query()->count(),
            'categoryCount' => Category::query()->count(),
            'holidayCount' => Holiday::query()->count(),
        ]);
    }
}
