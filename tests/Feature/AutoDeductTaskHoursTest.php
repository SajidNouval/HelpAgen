<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutoDeductTaskHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deducts_one_hour_on_each_effective_hour_tick(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Jakarta'));
        [$staff, $project, $category] = $this->createStaffProjectCategory();
        $taskId = $this->createActiveTask($staff, $project, $category, 16);

        $this->artisan('tasks:auto-deduct')->assertSuccessful();

        $this->assertSame('15.00', Task::query()->findOrFail($taskId)->remaining_hours);
        $this->assertSame('1.00', WorkLog::query()->where('task_id', $taskId)->value('hours_spent'));
        $this->assertSame('Auto-deduct jam kerja efektif harian', WorkLog::query()->where('task_id', $taskId)->value('notes'));
        $this->assertDatabaseHas('task_activity_logs', [
            'task_id' => $taskId,
            'type' => 'auto_progress',
            'message' => 'Sistem mencatat progres otomatis sebesar 1.00 jam.',
        ]);
    }

    public function test_it_carries_unused_hourly_capacity_into_the_next_task_and_sends_the_first_for_review(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Jakarta'));
        [$staff, $project, $category] = $this->createStaffProjectCategory();
        $firstTaskId = $this->createActiveTask($staff, $project, $category, 0.25);
        $secondTaskId = $this->createActiveTask($staff, $project, $category, 10);

        $this->artisan('tasks:auto-deduct')->assertSuccessful();

        $this->assertSame(Task::STATUS_IN_REVIEW, Task::query()->findOrFail($firstTaskId)->status);
        $this->assertSame('0.00', Task::query()->findOrFail($firstTaskId)->remaining_hours);
        $this->assertSame('9.25', Task::query()->findOrFail($secondTaskId)->remaining_hours);
        $this->assertSame(1.0, (float) WorkLog::query()->where('staff_id', $staff->id)->whereDate('work_date', '2026-12-02')->sum('hours_spent'));
    }

    public function test_it_does_not_deduct_hours_on_saturday(): void
    {
        $this->assertNoDeductionOn('2026-12-05');
    }

    public function test_it_does_not_deduct_hours_on_sunday(): void
    {
        $this->assertNoDeductionOn('2026-12-06');
    }

    public function test_it_does_not_deduct_hours_on_a_recorded_holiday(): void
    {
        $this->assertNoDeductionOn('2026-12-04', holiday: true);
    }

    public function test_it_moves_a_task_into_review_when_its_remaining_hours_reach_zero(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Jakarta'));
        [$staff, $project, $category] = $this->createStaffProjectCategory();
        $taskId = $this->createActiveTask($staff, $project, $category, 1);

        $this->artisan('tasks:auto-deduct')->assertSuccessful();

        $task = Task::query()->findOrFail($taskId);
        $this->assertSame(Task::STATUS_IN_REVIEW, $task->status);
        $this->assertSame('0.00', $task->remaining_hours);
        $this->assertSame('active', $project->fresh()->status);
        $this->assertDatabaseHas('task_activity_logs', ['task_id' => $taskId, 'type' => 'review_requested']);
    }

    public function test_it_does_not_duplicate_automatic_deduction_for_a_staff_member_in_the_same_hour(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Jakarta'));
        [$staff, $project, $category] = $this->createStaffProjectCategory();
        $taskId = $this->createActiveTask($staff, $project, $category, 16);

        $this->artisan('tasks:auto-deduct')->assertSuccessful();
        $this->artisan('tasks:auto-deduct')->assertSuccessful();

        $this->assertSame('15.00', Task::query()->findOrFail($taskId)->remaining_hours);
        $this->assertSame(1, WorkLog::query()->where('staff_id', $staff->id)->whereDate('work_date', '2026-12-02')->count());
    }

    private function assertNoDeductionOn(string $date, bool $holiday = false): void
    {
        $this->travelTo(CarbonImmutable::parse($date.' 16:00:00', 'Asia/Jakarta'));
        [$staff, $project, $category] = $this->createStaffProjectCategory();
        $taskId = $this->createActiveTask($staff, $project, $category, 16);

        if ($holiday) {
            Holiday::query()->create(['holiday_date' => $date, 'description' => 'Hari libur nasional']);
        }

        $this->artisan('tasks:auto-deduct')->assertSuccessful();

        $this->assertSame('16.00', Task::query()->findOrFail($taskId)->remaining_hours);
        $this->assertDatabaseMissing('work_logs', ['staff_id' => $staff->id, 'work_date' => $date]);
    }

    /** @return array{User, Project, Category} */
    private function createStaffProjectCategory(): array
    {
        $category = Category::query()->create(['name' => 'Web Development']);
        $staff = User::factory()->create(['role' => 'staff', 'daily_effective_hours' => 8]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::query()->create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'Proyek pengujian',
            'description' => null,
            'status' => 'active',
        ]);

        return [$staff, $project, $category];
    }

    private function createActiveTask(User $staff, Project $project, Category $category, float $remainingHours): int
    {
        return DB::table('tasks')->insertGetId([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Tugas pengujian',
            'description' => null,
            'estimated_hours' => 16,
            'remaining_hours' => $remainingHours,
            'start_date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
            'estimated_end_date' => CarbonImmutable::now('Asia/Jakarta')->addWeekday()->toDateString(),
            'status' => Task::STATUS_IN_PROGRESS,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
