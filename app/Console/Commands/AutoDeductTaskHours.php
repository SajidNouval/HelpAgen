<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\TaskActivityLogger;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoDeductTaskHours extends Command
{
    private const AUTO_LOG_NOTE = 'Auto-deduct jam kerja efektif harian';

    protected $signature = 'tasks:auto-deduct';

    protected $description = 'Kurangi otomatis jam tugas staff setiap jam kerja efektif';

    public function handle(TaskActivityLogger $activityLogger, WorkHourCalculator $calculator): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($timezone);
        $today = $now->startOfDay();

        if ($now->hour < 9 || $now->hour > 16) {
            $this->info('Pengurangan hanya berjalan setiap jam efektif, setelah satu jam kerja berlalu (09:00–16:00 WIB).');

            return self::SUCCESS;
        }

        if ($today->isWeekend() || Holiday::query()->whereDate('holiday_date', $today->toDateString())->exists()) {
            $this->info('Hari ini bukan hari kerja efektif; tidak ada jam tugas yang dikurangi.');

            return self::SUCCESS;
        }

        $staffIds = User::query()
            ->where('role', 'staff')
            ->whereHas('assignedTasks', fn ($query) => $query
                ->where('status', Task::STATUS_IN_PROGRESS))
            ->pluck('id');

        $totalDeducted = 0.0;
        $reviewTasks = 0;

        foreach ($staffIds as $staffId) {
            [$deducted, $reviewed] = DB::transaction(function () use ($staffId, $today, $now, $timezone, $activityLogger, $calculator): array {
                $staff = User::query()->lockForUpdate()->find($staffId);
                if (! $staff) {
                    return [0.0, 0];
                }

                $slotStart = $now->startOfHour();
                $slotEnd = $slotStart->addHour();
                if (WorkLog::query()
                    ->where('staff_id', $staff->id)
                    ->whereDate('work_date', $today->toDateString())
                    ->where('notes', self::AUTO_LOG_NOTE)
                    ->where('created_at', '>=', $slotStart->format('Y-m-d H:i:s'))
                    ->where('created_at', '<', $slotEnd->format('Y-m-d H:i:s'))
                    ->exists()) {
                    return [0.0, 0];
                }

                $deducted = 0.0;
                $reviewed = 0;
                $projectIds = [];
                $tasks = Task::query()
                    ->where('staff_id', $staff->id)
                    ->where('status', Task::STATUS_IN_PROGRESS)
                    ->orderBy('start_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->with('activityLogs')
                    ->get();

                // A tick accounts for the elapsed hour immediately before it (09:00 = 08:00–09:00).
                $intervalEnd = $now->startOfHour();
                $intervalStart = $intervalEnd->subHour();
                $effectiveHoursPerClockHour = max(0, (float) ($staff->daily_effective_hours ?? 8) / 8);
                $workCursor = $intervalStart;

                foreach ($tasks as $task) {
                    $projectIds[] = $task->project_id;
                    $remaining = max(0, (float) $task->remaining_hours);

                    if ($remaining <= 0) {
                        $task->update([
                            'actual_hours' => $calculator->actualHoursForTask($task, $intervalEnd),
                            'remaining_hours' => 0,
                            'status' => Task::STATUS_IN_REVIEW,
                        ]);
                        $activityLogger->record($task, null, 'review_requested', 'Sisa jam mencapai nol; tugas diajukan otomatis untuk peninjauan.', $intervalEnd);
                        $reviewed++;

                        continue;
                    }

                    $latestAssignment = $task->activityLogs->last(fn (TaskActivityLog $event): bool => in_array($event->type, ['admin_assigned', 'staff_accepted'], true));
                    $taskStart = $latestAssignment
                        ? $workCursor->max(CarbonImmutable::parse($latestAssignment->happened_at, $timezone))
                        : $workCursor;
                    if ($taskStart->greaterThanOrEqualTo($intervalEnd)) {
                        break;
                    }

                    $capacity = ($intervalEnd->getTimestamp() - $taskStart->getTimestamp()) / 3600 * $effectiveHoursPerClockHour;
                    if ($capacity <= 0) {
                        break;
                    }

                    $activityLogger->startWorkIfNeeded($task, $staff, $taskStart);
                    $hoursSpent = min($capacity, $remaining);
                    $task->remaining_hours = max(0, round($remaining - $hoursSpent, 2));
                    if ($task->remaining_hours <= 0) {
                        $task->actual_hours = $calculator->actualHoursForTask($task, $intervalEnd);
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
                        $intervalEnd,
                    );
                    if ($task->status === Task::STATUS_IN_REVIEW) {
                        $activityLogger->record($task, null, 'review_requested', 'Sisa jam mencapai nol; tugas diajukan otomatis untuk peninjauan.', $intervalEnd);
                    }

                    $clockSecondsSpent = (int) round($hoursSpent / $effectiveHoursPerClockHour * 3600);
                    $workCursor = $taskStart->addSeconds($clockSecondsSpent);
                    $deducted += $hoursSpent;
                }

                foreach (array_unique($projectIds) as $projectId) {
                    if (! Task::query()->where('project_id', $projectId)->where('status', '!=', Task::STATUS_COMPLETED)->exists()) {
                        Project::query()->whereKey($projectId)->update(['status' => 'completed']);
                    }
                }

                $calculator->rescheduleStaffQueue($staff, $now);

                return [$deducted, $reviewed];
            });

            $totalDeducted += $deducted;
            $reviewTasks += $reviewed;
        }

        $this->info(sprintf(
            'Auto-deduct jam ini selesai: %.2f jam dikurangi dan %d tugas diajukan untuk peninjauan.',
            $totalDeducted,
            $reviewTasks,
        ));

        return self::SUCCESS;
    }
}
