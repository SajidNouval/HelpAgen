<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ServicePortalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_a_new_project_with_its_category_and_estimate(): void
    {
        $category = Category::create(['name' => 'WiFi', 'description' => 'Jaringan nirkabel']);
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('customer.requests.new-program'), [
            'category_id' => $category->id,
            'title' => 'WiFi kantor',
            'description' => 'Pasang WiFi di kantor.',
            'classification' => 'minor',
        ]);

        $response->assertRedirect();
        $project = Project::query()->firstOrFail();
        $task = Task::query()->firstOrFail();
        $this->assertSame($category->id, $project->category_id);
        $this->assertSame($category->id, $task->category_id);
        $this->assertSame($project->id, $task->project_id);
        $this->assertSame('new_program', $task->type);
        $this->assertSame('80.00', $task->estimated_hours);
    }

    public function test_customer_sees_category_workload_range_until_staff_is_assigned(): void
    {
        $category = Category::create(['name' => 'WiFi']);
        $customer = User::factory()->create(['role' => 'customer']);
        $staffA = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $staffB = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $staffC = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);

        $this->createTaskForStaff($customer, $category, $staffB, 'B minor', 'minor');
        $this->createTaskForStaff($customer, $category, $staffC, 'C major', 'major');

        $this->actingAs($customer)->post(route('customer.requests.new-program'), [
            'category_id' => $category->id,
            'title' => 'Permintaan baru',
            'description' => 'Tugas WiFi baru.',
            'classification' => 'minor',
        ])->assertRedirect();

        $newTask = Task::query()->where('title', 'Permintaan baru')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('80–320 jam');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.tasks.assign', $newTask), [
            'staff_id' => $staffC->id,
            'classification' => 'minor',
        ])->assertRedirect();

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('320 jam');
    }

    private function createTaskForStaff(User $customer, Category $category, User $staff, string $title, string $classification): Task
    {
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => $title,
            'description' => null,
            'status' => 'active',
        ]);

        return Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => $classification,
            'title' => $title,
            'description' => null,
            'estimated_hours' => $classification === 'minor' ? 80 : 240,
            'remaining_hours' => $classification === 'minor' ? 80 : 240,
            'status' => Task::STATUS_PENDING,
        ]);
    }

    public function test_customer_cannot_submit_modification_for_another_customers_project(): void
    {
        $category = Category::create(['name' => 'Database']);
        $owner = User::factory()->create(['role' => 'customer']);
        $anotherCustomer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Database app',
            'description' => 'Proyek pemilik.',
            'status' => 'active',
        ]);

        $response = $this->actingAs($anotherCustomer)->post(route('customer.requests.modification'), [
            'project_id' => $project->id,
            'title' => 'Ubah skema',
            'description' => 'Tambah kolom.',
            'classification' => 'minor',
        ]);

        $response->assertSessionHasErrors('project_id');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_admin_can_only_assign_staff_with_matching_category(): void
    {
        $category = Category::create(['name' => 'Web Development']);
        $otherCategory = Category::create(['name' => 'WiFi']);
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $eligibleStaff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id, 'daily_effective_hours' => 8]);
        $otherStaff = User::factory()->create(['role' => 'staff', 'category_id' => $otherCategory->id]);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'Situs layanan',
            'description' => null,
            'status' => 'active',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Situs layanan',
            'description' => 'Pembuatan situs.',
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tasks.preview', [$task, 'staff_id' => $otherStaff->id]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.tasks.assign', $task), ['staff_id' => $otherStaff->id, 'classification' => 'minor'])
            ->assertSessionHasErrors('staff_id');

        $this->post(route('admin.tasks.assign', $task), ['staff_id' => $eligibleStaff->id, 'classification' => 'minor'])
            ->assertRedirect();

        $task->refresh();
        $this->assertSame($eligibleStaff->id, $task->staff_id);
        $this->assertNotNull($task->start_date);
        $this->assertNotNull($task->estimated_end_date);
        $this->assertDatabaseHas('task_activity_logs', [
            'task_id' => $task->id,
            'type' => 'admin_assigned',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_staff_can_claim_a_matching_unassigned_task_only_once(): void
    {
        $category = Category::create(['name' => 'WiFi']);
        $staffA = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $staffB = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'WiFi kantor',
            'description' => null,
            'status' => 'active',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Pasang access point',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => Task::STATUS_PENDING,
        ]);

        $this->actingAs($staffA)
            ->post(route('staff.tasks.accept', $task))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($staffA->id, $task->fresh()->staff_id);
        $this->assertSame(Task::STATUS_IN_PROGRESS, $task->fresh()->status);
        $this->assertDatabaseMissing('task_claims', ['task_id' => $task->id]);
        $this->assertDatabaseHas('task_activity_logs', [
            'task_id' => $task->id,
            'type' => 'staff_accepted',
            'actor_id' => $staffA->id,
        ]);
        $this->assertSame(80.0, app(WorkHourCalculator::class)->calculateSchedule($staffA, 'minor')['queued_hours']);

        $this->actingAs($staffB)
            ->post(route('staff.tasks.accept', $task))
            ->assertStatus(409);

        $this->assertSame($staffA->id, $task->fresh()->staff_id);

        $otherCategory = Category::create(['name' => 'Database']);
        $wrongCategoryStaff = User::factory()->create(['role' => 'staff', 'category_id' => $otherCategory->id]);
        $this->actingAs($wrongCategoryStaff)
            ->post(route('staff.tasks.accept', $task))
            ->assertForbidden();
    }

    public function test_simultaneous_staff_claims_are_awarded_to_the_lightest_active_queue(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-06 10:30:00.123000', 'UTC'));
        $category = Category::create(['name' => 'WiFi']);
        $staffA = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $staffB = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'WiFi kantor',
            'description' => null,
            'status' => 'active',
        ]);
        Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staffA->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Antrean Staff A',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => Task::STATUS_PENDING,
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Tugas yang diklaim',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => Task::STATUS_PENDING,
        ]);
        DB::table('task_claims')->insert([
            'task_id' => $task->id,
            'staff_id' => $staffB->id,
            'requested_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u'),
        ]);

        $this->actingAs($staffA)
            ->post(route('staff.tasks.accept', $task))
            ->assertRedirect();

        $this->assertSame($staffB->id, $task->fresh()->staff_id);
    }

    public function test_staff_sees_only_their_category_in_both_task_lists_while_admin_sees_all_categories(): void
    {
        $wifi = Category::create(['name' => 'WiFi']);
        $web = Category::create(['name' => 'Web Development']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $wifi->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $wifiProject = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $wifi->id,
            'title' => 'Proyek WiFi',
            'description' => null,
            'status' => 'active',
        ]);
        $webProject = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $web->id,
            'title' => 'Proyek Web',
            'description' => null,
            'status' => 'active',
        ]);

        $insertTask = function (Project $project, Category $category, string $title, string $status, string $date, ?int $staffId = null): void {
            DB::table('tasks')->insert([
                'project_id' => $project->id,
                'category_id' => $category->id,
                'staff_id' => $staffId,
                'type' => 'new_program',
                'classification' => 'minor',
                'title' => $title,
                'description' => null,
                'estimated_hours' => 80,
                'remaining_hours' => $status === Task::STATUS_COMPLETED ? 0 : 80,
                'start_date' => $date,
                'estimated_end_date' => $date,
                'status' => $status,
                'created_at' => $date.' 10:00:00',
                'updated_at' => $date.' 10:00:00',
            ]);
        };

        $insertTask($wifiProject, $wifi, 'WiFi sedang berjalan', Task::STATUS_PENDING, '2026-01-05', $staff->id);
        $insertTask($wifiProject, $wifi, 'WiFi paling baru', Task::STATUS_PENDING, '2026-01-06');
        $insertTask($wifiProject, $wifi, 'WiFi selesai', Task::STATUS_COMPLETED, '2026-01-04', $staff->id);
        $insertTask($webProject, $web, 'Website rahasia', Task::STATUS_PENDING, '2026-01-06');

        $this->actingAs($staff)
            ->get(route('staff.tasks.index'))
            ->assertOk()
            ->assertSeeInOrder(['WiFi paling baru', 'WiFi sedang berjalan', 'WiFi selesai'])
            ->assertDontSee('Website rahasia');

        $this->actingAs($admin)
            ->get(route('admin.tasks.index'))
            ->assertOk()
            ->assertSee('WiFi paling baru')
            ->assertSee('Website rahasia')
            ->assertSee('WiFi selesai');
    }

    public function test_staff_can_submit_early_finished_task_for_review_then_complete_it(): void
    {
        $category = Category::create(['name' => 'Jaringan']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id, 'daily_effective_hours' => 8]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'Jaringan kantor',
            'description' => null,
            'status' => 'active',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Jaringan kantor',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => 'in_progress',
        ]);

        $task->updateQuietly(['remaining_hours' => 24]);

        $this->actingAs($staff)
            ->post(route('staff.tasks.review', $task))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(Task::STATUS_IN_REVIEW, $task->fresh()->status);
        $this->assertSame('0.00', $task->fresh()->remaining_hours);
        $this->assertSame('active', $project->fresh()->status);

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Sedang Diperiksa')
            ->assertDontSee('Selesaikan');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Sedang Diperiksa')
            ->assertDontSee('Selesaikan');

        $anotherStaff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $this->actingAs($anotherStaff)
            ->post(route('staff.tasks.complete', $task))
            ->assertForbidden();
        $this->assertSame(Task::STATUS_IN_REVIEW, $task->fresh()->status);

        $this->actingAs($staff)
            ->get(route('staff.tasks.index'))
            ->assertOk()
            ->assertSee('Selesaikan');

        $this->post(route('staff.tasks.complete', $task))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(Task::STATUS_COMPLETED, $task->fresh()->status);
        $this->assertSame('completed', $project->fresh()->status);
        $this->assertSame(
            ['review_requested', 'completed'],
            $task->activityLogs()->pluck('type')->all(),
        );
    }

    public function test_each_role_portal_and_admin_management_pages_render(): void
    {
        $category = Category::create(['name' => 'WiFi']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id, 'daily_effective_hours' => 8]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('customer.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.categories.index'))->assertOk();
        $this->get(route('admin.staff.index'))->assertOk();
        $this->get(route('admin.holidays.index'))->assertOk();
        $this->get(route('admin.capacity.index'))->assertOk();
        $this->get(route('admin.tasks.index'))->assertOk();
    }

    public function test_task_saving_event_calculates_classification_dates_and_staff_queue(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-02 09:00:00', 'Asia/Jakarta'));
        $category = Category::create(['name' => 'WiFi']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'category_id' => $category->id,
            'daily_effective_hours' => 8,
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'WiFi office',
            'description' => null,
            'status' => 'active',
        ]);
        Holiday::create(['holiday_date' => '2026-01-05', 'description' => 'Libur Nasional']);

        $firstTask = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Tugas pertama',
            'estimated_hours' => 1,
            'remaining_hours' => 4,
            'status' => 'in_progress',
        ]);
        $firstTask->updateQuietly(['remaining_hours' => 4]);

        $nextTask = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'modification',
            'classification' => 'major',
            'title' => 'Tugas berikutnya',
            'estimated_hours' => 1,
            'remaining_hours' => 1,
            'status' => 'pending',
        ]);

        $this->assertSame('240.00', $nextTask->estimated_hours);
        $this->assertSame('240.00', $nextTask->remaining_hours);
        $this->assertSame('2026-01-02', $nextTask->start_date->toDateString());
        $this->assertSame('2026-02-16', $nextTask->estimated_end_date->toDateString());
        $this->assertSame(80.0, app(WorkHourCalculator::class)->hoursForClassification('minor'));
        $this->assertSame(240.0, app(WorkHourCalculator::class)->hoursForClassification('major'));
    }

    public function test_tasks_in_review_do_not_consume_staff_queue_hours(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-06 09:00:00', 'Asia/Jakarta'));
        $category = Category::create(['name' => 'WiFi']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'WiFi office',
            'description' => null,
            'status' => 'active',
        ]);

        $reviewTask = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Dalam peninjauan',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => Task::STATUS_IN_REVIEW,
        ]);
        $reviewTask->updateQuietly(['remaining_hours' => 24]);

        $schedule = app(WorkHourCalculator::class)->calculateSchedule($staff, 'minor');

        $this->assertSame(0.0, $schedule['queued_hours']);
        $this->assertSame('2026-01-06', $schedule['start_date']->toDateString());
    }

    public function test_task_saving_moves_an_in_progress_task_to_review_when_remaining_hours_reach_zero(): void
    {
        $category = Category::create(['name' => 'WiFi']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'WiFi office',
            'description' => null,
            'status' => 'active',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Pemasangan WiFi',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 80,
            'status' => Task::STATUS_IN_PROGRESS,
        ]);

        $task->remaining_hours = 0;
        $task->save();

        $this->assertSame(Task::STATUS_IN_REVIEW, $task->fresh()->status);
    }

    public function test_staff_daily_log_appears_in_customer_tracking_modal_without_leaving_the_page(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00', 'Asia/Jakarta'));
        $category = Category::create(['name' => 'Jaringan']);
        $staff = User::factory()->create(['role' => 'staff', 'category_id' => $category->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $anotherCustomer = User::factory()->create(['role' => 'customer']);
        $project = Project::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'title' => 'Jaringan kantor',
            'description' => null,
            'status' => 'active',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'category_id' => $category->id,
            'staff_id' => $staff->id,
            'type' => 'new_program',
            'classification' => 'minor',
            'title' => 'Konfigurasi jaringan',
            'description' => null,
            'estimated_hours' => 80,
            'remaining_hours' => 72,
            'status' => Task::STATUS_IN_PROGRESS,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.tasks.index'))
            ->assertOk()
            ->assertSee('Log')
            ->assertSee('Apa yang dikerjakan?');

        $this->post(route('staff.tasks.activity-logs.store', $task), [
            'happened_at' => '2026-12-03T14:35',
            'message' => 'Progress jaringan hari ini.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $activity = TaskActivityLog::query()->where('task_id', $task->id)->firstOrFail();
        $this->assertSame('daily_update', $activity->type);
        $this->assertSame('03/12/2026 14:35', $activity->happened_at->timezone('Asia/Jakarta')->format('d/m/Y H:i'));

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Tracking')
            ->assertSee('role="dialog"', false)
            ->assertSee('Progress jaringan hari ini.')
            ->assertSee('03/12/2026 14:35 WIB')
            ->assertSee($staff->name);

        $this->actingAs($anotherCustomer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertDontSee('Progress jaringan hari ini.');
    }

    public function test_monthly_effective_hours_excludes_weekends_and_recorded_holidays(): void
    {
        Holiday::create(['holiday_date' => '2026-01-01', 'description' => 'Tahun Baru']);
        Holiday::create(['holiday_date' => '2026-01-05', 'description' => 'Cuti Bersama']);

        $calculator = app(WorkHourCalculator::class);

        $this->assertSame(160.0, $calculator->getMonthlyEffectiveHours(1, 2026));
        $this->assertSame(120.0, $calculator->getMonthlyEffectiveHours(1, 2026, 6));
    }
}
