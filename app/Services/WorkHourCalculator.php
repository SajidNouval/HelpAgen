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

    /**
     * Estimate the date range for a task after the staff member's active queue.
     *
     * @return array{start_date: CarbonImmutable, estimated_end_date: CarbonImmutable, estimated_hours: float, queued_hours: float}
     */
    public function calculateSchedule(
        User $staff,
        string $classification,
        ?CarbonInterface $fromDate = null,
    ): array {
        $queuedHours = (float) $staff->assignedTasks()
            ->whereIn('status', [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS])
            ->sum('remaining_hours');

        $holidays = Holiday::query()->pluck('holiday_date');

        return $this->calculate(
            classification: $classification,
            dailyEffectiveHours: (float) $staff->daily_effective_hours,
            queuedHours: $queuedHours,
            fromDate: $fromDate ?? CarbonImmutable::now(config('app.timezone')),
            holidays: $holidays->all(),
        );
    }

    /**
     * Pure scheduling calculation, exposed separately for deterministic unit tests.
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
        if (! isset(self::CLASSIFICATION_HOURS[$classification])) {
            throw new InvalidArgumentException("Klasifikasi tugas tidak valid: {$classification}.");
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

        $cursor = CarbonImmutable::instance($fromDate)->startOfDay();
        $cursor = $this->nextWorkingDayOnOrAfter($cursor, $holidayDates);
        $remainingQueue = $queuedHours;

        while ($remainingQueue >= $dailyEffectiveHours) {
            $remainingQueue -= $dailyEffectiveHours;
            $cursor = $this->nextWorkingDayOnOrAfter($cursor->addDay(), $holidayDates);
        }

        $startDate = $cursor;
        $availableToday = $dailyEffectiveHours - $remainingQueue;
        $remainingTaskHours = self::CLASSIFICATION_HOURS[$classification];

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
            'estimated_hours' => self::CLASSIFICATION_HOURS[$classification],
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
