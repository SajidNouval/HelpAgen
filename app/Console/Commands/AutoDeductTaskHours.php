<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\TaskActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoDeductTaskHours extends Command
{
    private const AUTO_LOG_NOTE = 'Auto-deduct jam kerja efektif harian';

    protected $signature = 'tasks:auto-deduct';

    protected $description = 'Kurangi otomatis jam tugas staff pada hari kerja efektif';

    public function handle(TaskActivityLogger $activityLogger): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::now($timezone)->startOfDay();

        if ($today->isWeekend() || Holiday::query()->whereDate('holiday_date', $today->toDateString())->exists()) {
            $this->info('Hari ini bukan hari kerja efektif; tidak ada jam tugas yang dikurangi.');

            return self::SUCCESS;
        }

        $staffIds = User::query()
            ->where('role', 'staff')
            ->whereHas('assignedTasks', fn ($query) => $query
                ->where('status', Task::STATUS_IN_PROGRESS)
                ->whereDate('start_date', '<=', $today->toDateString()))
            ->pluck('id');

        $totalDeducted = 0.0;
        $reviewTasks = 0;

        foreach ($staffIds as $staffId) {
            [$deducted, $reviewed] = DB::transaction(function () use ($staffId, $today, $activityLogger): array {
                $staff = User::query()->lockForUpdate()->find($staffId);
                if (! $staff) {
                    return [0.0, 0];
                }

                if (WorkLog::query()
                    ->where('staff_id', $staff->id)
                    ->whereDate('work_date', $today->toDateString())
                    ->where('notes', self::AUTO_LOG_NOTE)
                    ->exists()) {
                    return [0.0, 0];
                }

                $capacity = max(0, (float) ($staff->daily_effective_hours ?? 8));
                $deducted = 0.0;
                $reviewed = 0;
                $projectIds = [];
                $tasks = Task::query()
                    ->where('staff_id', $staff->id)
                    ->where('status', Task::STATUS_IN_PROGRESS)
                    ->whereDate('start_date', '<=', $today->toDateString())
                    ->orderBy('start_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($tasks as $task) {
                    $projectIds[] = $task->project_id;
                    $remaining = max(0, (float) $task->remaining_hours);

                    if ($remaining <= 0) {
                        $task->update(['remaining_hours' => 0, 'status' => Task::STATUS_IN_REVIEW]);
                        $activityLogger->record($task, null, 'review_requested', 'Sisa jam mencapai nol; tugas diajukan otomatis untuk peninjauan.');
                        $reviewed++;

                        continue;
                    }

                    if ($capacity <= 0) {
                        continue;
                    }

                    $hoursSpent = min($capacity, $remaining);
                    $task->remaining_hours = max(0, round($remaining - $hoursSpent, 2));
                    if ($task->remaining_hours <= 0) {
                        $task->status = Task::STATUS_IN_REVIEW;
                        $reviewed++;
                    }
                    $task->save();

                    WorkLog::query()->create([
                        'task_id' => $task->id,
                        'staff_id' => $staff->id,
                        'work_date' => $today->toDateString(),
                        'hours_spent' => $hoursSpent,
                        'notes' => self::AUTO_LOG_NOTE,
                    ]);
                    $activityLogger->record(
                        $task,
                        null,
                        'auto_progress',
                        sprintf('Sistem mencatat progres otomatis sebesar %.2f jam.', $hoursSpent),
                    );
                    if ($task->status === Task::STATUS_IN_REVIEW) {
                        $activityLogger->record($task, null, 'review_requested', 'Sisa jam mencapai nol; tugas diajukan otomatis untuk peninjauan.');
                    }

                    $capacity -= $hoursSpent;
                    $deducted += $hoursSpent;
                }

                foreach (array_unique($projectIds) as $projectId) {
                    if (! Task::query()->where('project_id', $projectId)->where('status', '!=', Task::STATUS_COMPLETED)->exists()) {
                        Project::query()->whereKey($projectId)->update(['status' => 'completed']);
                    }
                }

                return [$deducted, $reviewed];
            });

            $totalDeducted += $deducted;
            $reviewTasks += $reviewed;
        }

        $this->info(sprintf(
            'Auto-deduct selesai: %.2f jam dikurangi dan %d tugas diajukan untuk peninjauan.',
            $totalDeducted,
            $reviewTasks,
        ));

        return self::SUCCESS;
    }
}
