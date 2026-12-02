<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class WorkHourCalculator
{
    private const CLASSIFICATION_HOURS = [
        'minor' => 80.0,
        'major' => 240.0,
    ];

    public function hoursForClassification(string $classification): float
    {
        if (! isset(self::CLASSIFICATION_HOURS[$classification])) {
            throw new InvalidArgumentException("Klasifikasi tugas tidak valid: {$classification}.");
        }

        return self::CLASSIFICATION_HOURS[$classification];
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
    ): array {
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
        );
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
    ): array {
        $taskHours = $this->hoursForClassification($classification);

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

        $cursor = CarbonImmutable::instance($fromDate)->startOfDay();
        $cursor = $this->nextWorkingDayOnOrAfter($cursor, $holidayDates);
        $remainingQueue = $queuedHours;

        while ($remainingQueue >= $dailyEffectiveHours) {
            $remainingQueue -= $dailyEffectiveHours;
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
        }

        $startDate = $cursor;
        $availableToday = $dailyEffectiveHours - $remainingQueue;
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
