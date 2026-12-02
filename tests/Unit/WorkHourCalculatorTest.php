<?php

namespace Tests\Unit;

use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WorkHourCalculatorTest extends TestCase
{
    public function test_minor_task_uses_queue_remainder_and_skips_weekends_and_holidays(): void
    {
        $schedule = (new WorkHourCalculator)->calculate(
            classification: 'minor',
            dailyEffectiveHours: 8,
            queuedHours: 4,
            fromDate: CarbonImmutable::parse('2026-01-02'),
            holidays: ['2026-01-05'],
        );

        $this->assertSame('2026-01-02', $schedule['start_date']->toDateString());
        $this->assertSame('2026-01-19', $schedule['estimated_end_date']->toDateString());
        $this->assertSame(80.0, $schedule['estimated_hours']);
    }

    public function test_major_task_skips_a_holiday_before_its_start_date(): void
    {
        $schedule = (new WorkHourCalculator)->calculate(
            classification: 'major',
            dailyEffectiveHours: 8,
            queuedHours: 0,
            fromDate: CarbonImmutable::parse('2026-01-05'),
            holidays: ['2026-01-05'],
        );

        $this->assertSame('2026-01-06', $schedule['start_date']->toDateString());
        $this->assertSame('2026-02-16', $schedule['estimated_end_date']->toDateString());
        $this->assertSame(240.0, $schedule['estimated_hours']);
    }

    public function test_it_rejects_unknown_classifications(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WorkHourCalculator)->calculate(
            classification: 'urgent',
            dailyEffectiveHours: 8,
            queuedHours: 0,
            fromDate: CarbonImmutable::parse('2026-01-05'),
        );
    }
}
