<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Holiday;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    }

    public function test_staff_work_log_reduces_remaining_task_hours(): void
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

        $response = $this->actingAs($staff)->post(route('staff.tasks.work-logs.store', $task), [
            'work_date' => now()->subWeek()->startOfWeek()->addDay()->toDateString(),
            'hours_spent' => 3,
            'notes' => 'Konfigurasi perangkat.',
        ]);
        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('77.00', $task->fresh()->remaining_hours);
        $this->assertDatabaseHas('work_logs', ['task_id' => $task->id, 'staff_id' => $staff->id, 'hours_spent' => '3.00']);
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

    public function test_monthly_effective_hours_excludes_weekends_and_recorded_holidays(): void
    {
        Holiday::create(['holiday_date' => '2026-01-01', 'description' => 'Tahun Baru']);
        Holiday::create(['holiday_date' => '2026-01-05', 'description' => 'Cuti Bersama']);

        $calculator = app(WorkHourCalculator::class);

        $this->assertSame(160.0, $calculator->getMonthlyEffectiveHours(1, 2026));
        $this->assertSame(120.0, $calculator->getMonthlyEffectiveHours(1, 2026, 6));
    }
}
