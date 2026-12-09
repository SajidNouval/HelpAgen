<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Category;
use App\Models\ClassificationEstimate;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;

class WorkHourCalculator
{
    public function hoursForClassification(string $classification): float
    {
        $hours = ClassificationEstimate::hoursMap();
        if (! isset($hours[$classification])) {
            throw new InvalidArgumentException("Klasifikasi tugas tidak valid: {$classification}.");
        }

        return $hours[$classification];
    }

    /**
     * Estimate the date range for a task after the staff member's active queue.
     *
     * @return array{start_date: CarbonImmutable, estimated_end_date: CarbonImmutable, estimated_hours: float, queued_hours: float}
     */
    public function calculateSchedule(
        User $staff,
        string $classification,
        ?CarbonInterface $fromDate = null,
        ?int $excludeTaskId = null,
        ?float $taskHoursOverride = null,
    ): array {
        // One staff member has one shared queue, even when their tasks span several categories.
        $queue = $staff->assignedTasks()
            ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS]);

        if ($excludeTaskId !== null) {
            $queue->where('id', '!=', $excludeTaskId);
        }

        $queuedHours = (float) $queue->sum('remaining_hours');
        $holidays = Holiday::query()->pluck('holiday_date');

        return $this->calculate(
            classification: $classification,
            dailyEffectiveHours: (float) ($staff->daily_effective_hours ?: 8),
            queuedHours: $queuedHours,
            fromDate: $fromDate ?? CarbonImmutable::now(config('app.timezone')),
            holidays: $holidays->all(),
            taskHoursOverride: $taskHoursOverride,
        );
    }

    /** Recalculate dates for every active task in one staff member's shared queue. */
    public function rescheduleStaffQueue(User $staff, ?CarbonInterface $fromDate = null): void
    {
        $queue = $staff->assignedTasks()
            ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        if ($queue->isEmpty()) {
            return;
        }

        $dailyHours = (float) ($staff->daily_effective_hours ?: 8);
        $holidays = Holiday::query()->pluck('holiday_date')->all();
        $cursorDate = $fromDate ?? CarbonImmutable::now(config('app.timezone'));
        $queuedHours = 0.0;

        foreach ($queue as $task) {
            $remainingHours = (float) $task->remaining_hours;
            if ($remainingHours <= 0) {
                if ($task->start_date !== null || $task->estimated_end_date !== null) {
                    $task->forceFill(['start_date' => null, 'estimated_end_date' => null])->saveQuietly();
                }

                continue;
            }

            $schedule = $this->calculate(
                classification: $task->classification,
                dailyEffectiveHours: $dailyHours,
                queuedHours: $queuedHours,
                fromDate: $cursorDate,
                holidays: $holidays,
                taskHoursOverride: $remainingHours,
            );

            $startDate = $schedule['start_date']->toDateString();
            $endDate = $schedule['estimated_end_date']->toDateString();
            if ($task->start_date?->toDateString() !== $startDate || $task->estimated_end_date?->toDateString() !== $endDate) {
                $task->forceFill([
                    'start_date' => $startDate,
                    'estimated_end_date' => $endDate,
                ])->saveQuietly();
            }

            $queuedHours += $remainingHours;
        }
    }

    /** Recalculate all active staff queues after the working calendar changes. */
    public function rescheduleAllStaffQueues(?CarbonInterface $fromDate = null): void
    {
        User::query()
            ->where('role', 'staff')
            ->get()
            ->each(fn (User $staff) => $this->rescheduleStaffQueue($staff, $fromDate));
    }

    /**
     * Summarize the workload-based estimate shown to a customer.
     * Unassigned tasks show the range across matching staff; assigned tasks use that staff's active queue.
     *
     * @return array{min_hours: float, max_hours: float, min_end_date: ?CarbonImmutable, max_end_date: ?CarbonImmutable, staff_count: int}
     */
    public function customerEstimate(Task $task): array
    {
        $taskHours = (float) $task->remaining_hours;

        if ($task->staff_id !== null) {
            $staff = $task->staff;
            $hours = (float) $task->estimated_hours;

            if (in_array($task->status, [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS], true)) {
                $queue = $staff->assignedTasks()
                    ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
                    ->orderBy('start_date')
                    ->orderBy('id')
                    ->get(['id', 'remaining_hours']);
                $hours = 0.0;

                foreach ($queue as $queuedTask) {
                    $hours += (float) $queuedTask->remaining_hours;

                    if ((int) $queuedTask->id === (int) $task->id) {
                        break;
                    }
                }
            }

            return [
                'min_hours' => $hours,
                'max_hours' => $hours,
                'min_end_date' => $task->estimated_end_date ? CarbonImmutable::instance($task->estimated_end_date) : null,
                'max_end_date' => $task->estimated_end_date ? CarbonImmutable::instance($task->estimated_end_date) : null,
                'staff_count' => 1,
            ];
        }

        $staffMembers = User::query()
            ->where('role', 'staff')
            ->whereHas('categories', fn ($query) => $query->where('categories.id', $task->category_id))
            ->with('categories')
            ->get();

        if ($staffMembers->isEmpty()) {
            return [
                'min_hours' => $taskHours,
                'max_hours' => $taskHours,
                'min_end_date' => null,
                'max_end_date' => null,
                'staff_count' => 0,
            ];
        }

        $now = CarbonImmutable::now(config('app.timezone'));
        $holidays = Holiday::query()->pluck('holiday_date')->all();
        $estimates = $staffMembers->map(function (User $staff) use ($task, $taskHours, $now, $holidays): array {
            $schedule = $this->calculateSchedule($staff, $task->classification);
            $unassigned = $this->unassignedQueueForStaff($staff, $task);
            $dailyHours = (float) ($staff->daily_effective_hours ?: 8);
            $minimumQueue = $schedule['queued_hours'] + $unassigned['forced_hours'];
            $maximumQueue = $schedule['queued_hours'] + $unassigned['total_hours'];
            $minimumSchedule = $unassigned['forced_hours'] > 0
                ? $this->calculate($task->classification, $dailyHours, $minimumQueue, $now, $holidays)
                : $schedule;
            $maximumSchedule = $this->calculate($task->classification, $dailyHours, $maximumQueue, $now, $holidays);

            return [
                'minimum_hours' => $minimumQueue + $taskHours,
                'maximum_hours' => $maximumQueue + $taskHours,
                'minimum_end_date' => $minimumSchedule['estimated_end_date'],
                'maximum_end_date' => $maximumSchedule['estimated_end_date'],
            ];
        });

        $minimumEstimate = $estimates->sortBy('minimum_hours')->first();
        $maximumEstimate = $estimates->sortBy('maximum_hours')->last();

        return [
            'min_hours' => (float) $minimumEstimate['minimum_hours'],
            'max_hours' => (float) $maximumEstimate['maximum_hours'],
            'min_end_date' => $minimumEstimate['minimum_end_date'],
            'max_end_date' => $maximumEstimate['maximum_end_date'],
            'staff_count' => $staffMembers->count(),
        ];
    }

    /**
     * Preview a not-yet-submitted request against the current staff queue and older unassigned requests.
     *
     * @return array{min_hours: float, max_hours: float, min_end_date: ?CarbonImmutable, max_end_date: ?CarbonImmutable, staff_count: int}
     */
    public function previewCategoryEstimate(Category $category, string $classification): array
    {
        $taskHours = $this->hoursForClassification($classification);
        $staffMembers = User::query()
            ->where('role', 'staff')
            ->whereHas('categories', fn ($query) => $query->where('categories.id', $category->id))
            ->with('categories')
            ->get();

        if ($staffMembers->isEmpty()) {
            return [
                'min_hours' => $taskHours,
                'max_hours' => $taskHours,
                'min_end_date' => null,
                'max_end_date' => null,
                'staff_count' => 0,
            ];
        }

        $now = CarbonImmutable::now(config('app.timezone'));
        $holidays = Holiday::query()->pluck('holiday_date')->all();
        $estimates = $staffMembers->map(function (User $staff) use ($classification, $taskHours, $now, $holidays): array {
            $schedule = $this->calculateSchedule($staff, $classification);
            $unassigned = $this->unassignedQueueForStaff($staff);
            $dailyHours = (float) ($staff->daily_effective_hours ?: 8);
            $minimumQueue = $schedule['queued_hours'] + $unassigned['forced_hours'];
            $maximumQueue = $schedule['queued_hours'] + $unassigned['total_hours'];
            $minimumSchedule = $unassigned['forced_hours'] > 0
                ? $this->calculate($classification, $dailyHours, $minimumQueue, $now, $holidays)
                : $schedule;
            $maximumSchedule = $this->calculate($classification, $dailyHours, $maximumQueue, $now, $holidays);

            return [
                'minimum_hours' => $minimumQueue + $taskHours,
                'maximum_hours' => $maximumQueue + $taskHours,
                'minimum_end_date' => $minimumSchedule['estimated_end_date'],
                'maximum_end_date' => $maximumSchedule['estimated_end_date'],
            ];
        });

        $minimumEstimate = $estimates->sortBy('minimum_hours')->first();
        $maximumEstimate = $estimates->sortBy('maximum_hours')->last();

        return [
            'min_hours' => (float) $minimumEstimate['minimum_hours'],
            'max_hours' => (float) $maximumEstimate['maximum_hours'],
            'min_end_date' => $minimumEstimate['minimum_end_date'],
            'max_end_date' => $maximumEstimate['maximum_end_date'],
            'staff_count' => $staffMembers->count(),
        ];
    }

    /**
     * Pending unassigned work that could share this staff member's single cross-category queue.
     * Work in a category with only this one eligible staff member is unavoidable; all other work
     * contributes to the upper estimate because it may be assigned to this staff member.
     *
     * @return array{total_hours: float, forced_hours: float}
     */
    private function unassignedQueueForStaff(User $staff, ?Task $beforeTask = null): array
    {
        $categoryIds = $staff->categories->modelKeys();
        if ($categoryIds === []) {
            return ['total_hours' => 0.0, 'forced_hours' => 0.0];
        }

        $query = Task::query()
            ->whereIn('category_id', $categoryIds)
            ->whereNull('staff_id')
            ->where('status', Task::STATUS_PENDING);

        if ($beforeTask !== null) {
            $query->where(function ($query) use ($beforeTask): void {
                $query->where('created_at', '<', $beforeTask->created_at)
                    ->orWhere(function ($sameTimestamp) use ($beforeTask): void {
                        $sameTimestamp->where('created_at', $beforeTask->created_at)
                            ->where('id', '<', $beforeTask->id);
                    });
            });
        }

        $pendingTasks = $query->get(['category_id', 'remaining_hours']);
        $staffCounts = DB::table('category_user')
            ->join('users', 'users.id', '=', 'category_user.user_id')
            ->where('users.role', 'staff')
            ->whereIn('category_user.category_id', $categoryIds)
            ->groupBy('category_user.category_id')
            ->selectRaw('category_user.category_id, COUNT(DISTINCT category_user.user_id) as staff_count')
            ->pluck('staff_count', 'category_id');

        return [
            'total_hours' => (float) $pendingTasks->sum(fn (Task $task) => (float) $task->remaining_hours),
            'forced_hours' => (float) $pendingTasks
                ->filter(fn (Task $task) => (int) $staffCounts->get($task->category_id, 0) === 1)
                ->sum(fn (Task $task) => (float) $task->remaining_hours),
        ];
    }

    public function getMonthlyEffectiveHours(int $month, int $year, float $dailyEffectiveHours = 8): float
    {
        if ($month < 1 || $month > 12 || $year < 1 || $dailyEffectiveHours <= 0) {
            throw new InvalidArgumentException('Bulan, tahun, atau jam kerja efektif tidak valid.');
        }

        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, config('app.timezone'));
        $end = $start->endOfMonth();
        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => substr((string) $date, 0, 10))
            ->all();

        $workingDays = 0;
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            if ($date->isWeekday() && ! in_array($date->toDateString(), $holidayDates, true)) {
                $workingDays++;
            }
        }

        return $workingDays * $dailyEffectiveHours;
    }

    /** Count effective working hours between two timestamps, clipped to 08:00–16:00. */
    public function effectiveHoursBetween(CarbonInterface $start, CarbonInterface $end, float $dailyEffectiveHours = 8): float
    {
        if ($dailyEffectiveHours <= 0) {
            throw new InvalidArgumentException('Jam kerja efektif harian harus lebih dari 0.');
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $start = CarbonImmutable::instance($start)->setTimezone($timezone);
        $end = CarbonImmutable::instance($end)->setTimezone($timezone);
        if ($end->lessThanOrEqualTo($start)) {
            return 0.0;
        }

        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')->map(fn ($date) => substr((string) $date, 0, 10))->all();
        $total = 0.0;

        for ($date = $start->startOfDay(); $date->lte($end->startOfDay()); $date = $date->addDay()) {
            if ($date->isWeekend() || in_array($date->toDateString(), $holidayDates, true)) {
                continue;
            }

            $workStart = $date->setTime(8, 0);
            $workEnd = $date->setTime(16, 0);
            $overlapStart = $start->greaterThan($workStart) ? $start : $workStart;
            $overlapEnd = $end->lessThan($workEnd) ? $end : $workEnd;
            if ($overlapEnd->greaterThan($overlapStart)) {
                $total += ($overlapEnd->getTimestamp() - $overlapStart->getTimestamp()) / 3600 * ($dailyEffectiveHours / 8);
            }
        }

        return round($total, 2);
    }

    /** Resolve the task's actual effective duration from its start and finish events. */
    public function actualHoursForTask(Task $task, ?CarbonInterface $finishedAt = null): float
    {
        if ($task->actual_hours !== null) {
            return (float) $task->actual_hours;
        }

        $events = $task->relationLoaded('activityLogs')
            ? $task->activityLogs
            : $task->activityLogs()->get();

        $latestAssignment = $events->last(fn ($event) => in_array($event->type, ['admin_assigned', 'staff_accepted'], true));
        $isAfterLatestAssignment = fn ($event): bool => $latestAssignment === null || $event->id > $latestAssignment->id;
        $startedAt = $events->last(fn ($event) => $event->type === 'work_started'
            && ! str_starts_with($event->message, 'Tugas langsung mulai dikerjakan setelah')
            && ! str_starts_with($event->message, 'Tugas mulai dikerjakan otomatis setelah penugasan')
            && $isAfterLatestAssignment($event))?->happened_at;

        // A manually entered first daily update is also evidence that work began.
        $startedAt ??= $events->first(fn ($event) => $event->type === 'daily_update' && $isAfterLatestAssignment($event))?->happened_at;

        // Recover the start of an older auto-deducted task whose only start marker was assignment.
        if (! $startedAt) {
            $firstAutoLog = $task->workLogs()
                ->where('notes', 'Auto-deduct jam kerja efektif harian')
                ->orderBy('id')
                ->first();

            if ($firstAutoLog) {
                $createdAt = CarbonImmutable::parse($firstAutoLog->created_at, config('app.timezone'));
                $slotEnd = $createdAt->startOfHour();
                $slotStart = $slotEnd->subHour();
                $previousSlotHours = (float) WorkLog::query()
                    ->where('staff_id', $firstAutoLog->staff_id)
                    ->whereDate('work_date', $firstAutoLog->work_date)
                    ->where('notes', 'Auto-deduct jam kerja efektif harian')
                    ->where('created_at', '>=', $slotEnd->format('Y-m-d H:i:s'))
                    ->where('created_at', '<', $slotEnd->addHour()->format('Y-m-d H:i:s'))
                    ->where('id', '<', $firstAutoLog->id)
                    ->sum('hours_spent');
                $dailyHours = (float) ($task->staff?->daily_effective_hours ?: 8);
                $clockSeconds = (int) round($previousSlotHours / ($dailyHours / 8) * 3600);
                $startedAt = $slotStart->addSeconds($clockSeconds);

                if ($latestAssignment) {
                    $startedAt = $startedAt->max(CarbonImmutable::parse($latestAssignment->happened_at, config('app.timezone')));
                }
            }
        }

        if (! $startedAt) {
            return 0.0;
        }

        $startedAt = CarbonImmutable::parse($startedAt, config('app.timezone'));
        $finishEvent = $events->first(fn ($event) => in_array($event->type, ['review_requested', 'completed'], true)
            && CarbonImmutable::parse($event->happened_at)->greaterThanOrEqualTo($startedAt));
        $endedAt = $finishEvent?->happened_at ?? $finishedAt ?? now(config('app.timezone'));
        $dailyHours = (float) ($task->staff?->daily_effective_hours ?: 8);

        return $this->effectiveHoursBetween($startedAt, CarbonImmutable::parse($endedAt, config('app.timezone')), $dailyHours);
    }

    /**
     * Pure scheduling calculation for deterministic tests and non-model callers.
     *
     * @param  iterable<string|CarbonInterface>  $holidays
     * @return array{start_date: CarbonImmutable, estimated_end_date: CarbonImmutable, estimated_hours: float, queued_hours: float}
     */
    public function calculate(
        string $classification,
        float $dailyEffectiveHours,
        float $queuedHours,
        CarbonInterface $fromDate,
        iterable $holidays = [],
        ?float $taskHoursOverride = null,
    ): array {
        $taskHours = $taskHoursOverride ?? $this->hoursForClassification($classification);

        if ($taskHours <= 0) {
            throw new InvalidArgumentException('Estimasi jam tugas harus lebih dari 0.');
        }

        if ($dailyEffectiveHours <= 0) {
            throw new InvalidArgumentException('Jam kerja efektif harian harus lebih dari 0.');
        }

        if ($queuedHours < 0) {
            throw new InvalidArgumentException('Total antrean jam kerja tidak boleh negatif.');
        }

        $holidayDates = [];
        foreach ($holidays as $holiday) {
            $holidayDates[] = $holiday instanceof CarbonInterface
                ? $holiday->toDateString()
                : substr((string) $holiday, 0, 10);
        }

        // Callers supply application-local time; keeping this calculation pure also makes explicit test dates deterministic.
        $localNow = CarbonImmutable::instance($fromDate);
        $cursor = $this->nextWorkingDayOnOrAfter($localNow->startOfDay(), $holidayDates);
        $workdayStart = $cursor->setTime(8, 0);
        $workdayEnd = $cursor->setTime(16, 0);
        $effectiveStart = $cursor->isSameDay($localNow)
            ? $localNow->max($workdayStart)
            : $workdayStart;
        $availableToday = $effectiveStart->lessThan($workdayEnd)
            ? ($workdayEnd->getTimestamp() - $effectiveStart->getTimestamp()) / 3600 * ($dailyEffectiveHours / 8)
            : 0.0;

        if ($availableToday <= 0) {
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
            $availableToday = $dailyEffectiveHours;
        }

        $remainingQueue = $queuedHours;

        if ($remainingQueue >= $availableToday) {
            $remainingQueue -= $availableToday;
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
            $availableToday = $dailyEffectiveHours;
        } else {
            $availableToday -= $remainingQueue;
            $remainingQueue = 0.0;
        }

        while ($remainingQueue >= $dailyEffectiveHours) {
            $remainingQueue -= $dailyEffectiveHours;
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
        }

        if ($remainingQueue > 0) {
            $availableToday -= $remainingQueue;
        }

        $startDate = $cursor;
        $remainingTaskHours = $taskHours;

        while ($remainingTaskHours > 0) {
            if ($remainingTaskHours <= $availableToday) {
                $endDate = $cursor;
                break;
            }

            $remainingTaskHours -= $availableToday;
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
            $availableToday = $dailyEffectiveHours;
        }

        return [
            'start_date' => $startDate,
            'estimated_end_date' => $endDate,
            'estimated_hours' => $taskHours,
            'queued_hours' => $queuedHours,
        ];
    }

    /** @param list<string> $holidays */
    private function nextWorkingDayOnOrAfter(CarbonImmutable $date, array $holidays): CarbonImmutable
    {
        while ($date->isWeekend() || in_array($date->toDateString(), $holidays, true)) {
            $date = $date->addDay();
        }

        return $date;
    }
}
