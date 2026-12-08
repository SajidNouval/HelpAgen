<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ClassificationEstimate;
use App\Models\ModuleDocument;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskActivityLogger;
use App\Services\WorkHourCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function form(Request $request, WorkHourCalculator $calculator): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $estimates = $categories->mapWithKeys(function (Category $category) use ($calculator): array {
            $format = static fn (array $estimate): array => [
                'min_hours' => $estimate['min_hours'],
                'max_hours' => $estimate['max_hours'],
                'min_end_date' => $estimate['min_end_date']?->format('d/m/Y'),
                'max_end_date' => $estimate['max_end_date']?->format('d/m/Y'),
                'staff_count' => $estimate['staff_count'],
            ];

            return [$category->id => [
                'minor' => $format($calculator->previewCategoryEstimate($category, 'minor')),
                'standar' => $format($calculator->previewCategoryEstimate($category, 'standar')),
                'besar' => $format($calculator->previewCategoryEstimate($category, 'besar')),
            ]];
        });

        return view('customer.form', [
            'categories' => $categories,
            'modules' => ModuleDocument::query()->where('user_id', $request->user()->id)->orderBy('title')->get(),
            'projects' => $request->user()->customerProjects()->where('status', 'completed')->with('category')->orderBy('title')->get(),
            'estimates' => $estimates,
            'classificationHours' => ClassificationEstimate::hoursMap(),
            'submissionToken' => old('_submission_token', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, TaskActivityLogger $activityLogger, WorkHourCalculator $calculator): RedirectResponse
    {
        $customerId = $request->user()->id;
        $validated = $request->validate([
            '_submission_token' => ['required', 'uuid'],
            'request_kind' => ['required', Rule::in(['regular', 'urgent'])],
            'requester_name' => ['required', 'string', 'max:255'],
            'requester_email' => ['required', 'email', 'max:255'],
            'requester_phone' => ['required', 'string', 'max:30'],
            'requester_unit' => ['required', 'string', 'max:255'],
            'application' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) use ($customerId): void {
                if ($value !== 'new' && ! Project::query()->where('customer_id', $customerId)->where('status', 'completed')->whereKey($value)->exists()) {
                    $fail('Pilih proyek selesai milik Anda.');
                }
            }],
            'category_id' => [Rule::requiredIf($request->input('application') === 'new'), 'nullable', 'exists:categories,id'],
            'module_document_id' => ['nullable', Rule::exists('module_documents', 'id')->where('user_id', $customerId)],
            'title' => ['required', 'string', 'max:255'],
            'classification' => ['required', Rule::in(['minor', 'standar', 'besar'])],
            'background' => ['required', 'string', 'max:10000'],
            'current_condition' => ['required', 'string', 'max:10000'],
            'expected_change' => ['required', 'string', 'max:10000'],
            'unit_benefit' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'desired_completion_date' => ['required', 'date', 'after_or_equal:today'],
            'target_impact' => ['required', 'string', 'max:10000'],
            'urgent_reason' => ['required_if:request_kind,urgent', 'nullable', 'string', 'max:10000'],
            'confirmation' => ['accepted'],
        ], [
            'application.required' => 'Pilih aplikasi atau proyek terlebih dahulu.',
            'requester_name.required' => 'Nama pemohon wajib diisi.',
            'requester_email.required' => 'Email pemohon wajib diisi.',
            'requester_email.email' => 'Masukkan alamat email yang valid.',
            'requester_phone.required' => 'Nomor HP wajib diisi.',
            'requester_unit.required' => 'Unit kerja wajib diisi.',
            'category_id.required' => 'Pilih kategori layanan untuk proyek baru.',
            'title.required' => 'Judul wajib diisi.',
            'classification.required' => 'Pilih klasifikasi tugas.',
            'background.required' => 'Latar belakang wajib diisi.',
            'current_condition.required' => 'Kondisi saat ini wajib diisi.',
            'expected_change.required' => 'Perubahan yang diharapkan wajib diisi.',
            'unit_benefit.required' => 'Manfaat bagi unit kerja wajib diisi.',
            'request_kind.required' => 'Pilih jenis kebutuhan.',
            'priority.required' => 'Pilih tingkat kebutuhan.',
            'desired_completion_date.required' => 'Pilih tanggal penyelesaian yang diharapkan.',
            'desired_completion_date.after_or_equal' => 'Tanggal penyelesaian harus hari ini atau setelahnya.',
            'target_impact.required' => 'Dampak apabila target tidak terpenuhi wajib diisi.',
            'urgent_reason.required_if' => 'Dasar kebutuhan mendesak wajib diisi.',
            'confirmation.accepted' => 'Konfirmasi wajib dicentang sebelum pengajuan dikirim.',
        ]);

        $token = $validated['_submission_token'];
        if (Task::query()->where('submission_token', $token)->exists()) {
            return redirect()->route('customer.dashboard')->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        try {
            DB::transaction(function () use ($validated, $customerId, $request, $activityLogger, $calculator, $token): void {
            $isNew = $validated['application'] === 'new';
            if ($isNew) {
                $category = Category::query()->findOrFail($validated['category_id']);
                $project = Project::create([
                    'customer_id' => $customerId,
                    'category_id' => $category->id,
                    'title' => $validated['title'],
                    'description' => $validated['background'],
                    'status' => 'active',
                ]);
            } else {
                $project = Project::query()->where('customer_id', $customerId)->where('status', 'completed')->lockForUpdate()->findOrFail($validated['application']);
                $category = $project->category;
                $project->update(['status' => 'active']);
            }

            $hours = $calculator->hoursForClassification($validated['classification']);
            $task = $project->tasks()->create([
                'category_id' => $category->id,
                'module_document_id' => $validated['module_document_id'] ?? null,
                'type' => $isNew ? 'new_program' : 'modification',
                'classification' => $validated['classification'],
                'title' => $validated['title'],
                'description' => $validated['background'],
                'estimated_hours' => $hours,
                'remaining_hours' => $hours,
                'status' => Task::STATUS_PENDING,
                'submission_token' => $token,
                'requester_name' => $validated['requester_name'],
                'requester_email' => $validated['requester_email'],
                'requester_phone' => $validated['requester_phone'],
                'requester_unit' => $validated['requester_unit'],
                'request_kind' => $validated['request_kind'],
                'priority' => $validated['priority'],
                'desired_completion_date' => $validated['desired_completion_date'],
                'background' => $validated['background'],
                'current_condition' => $validated['current_condition'],
                'expected_change' => $validated['expected_change'],
                'unit_benefit' => $validated['unit_benefit'],
                'target_impact' => $validated['target_impact'],
                'urgent_reason' => $validated['request_kind'] === 'urgent' ? $validated['urgent_reason'] : null,
            ]);
            $activityLogger->record($task, $request->user(), 'submitted', 'Pengajuan '.$validated['request_kind'].' dikirim oleh '.$validated['requester_name'].'.');
            });
        } catch (QueryException $exception) {
            if (! Task::query()->where('submission_token', $token)->exists()) {
                throw $exception;
            }

            return redirect()->route('customer.dashboard')->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        return redirect()->route('customer.dashboard')->with('success', 'Pengajuan berhasil dikirim.');
    }

    public function index(Request $request, WorkHourCalculator $calculator): View
    {
        $customer = $request->user();
        $status = $request->query('status');
        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $search = trim((string) $request->query('q', ''));

        $tasks = Task::query()
            ->whereHas('project', fn ($query) => $query->where('customer_id', $customer->id))
            ->with(['project.customer', 'category', 'module', 'moduleDocument', 'staff', 'activityLogs.actor'])
            ->when(in_array($status, [Task::STATUS_PENDING, Task::STATUS_IN_PROGRESS, Task::STATUS_IN_REVIEW, Task::STATUS_COMPLETED], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('tasks.title', 'like', '%'.$search.'%')
                        ->orWhere('tasks.description', 'like', '%'.$search.'%')
                        ->orWhereHas('project', fn ($project) => $project->where('title', 'like', '%'.$search.'%'))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('staff', fn ($staff) => $staff->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('created_at')->orderBy('id'), fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();
        $tasks->getCollection()->each(function (Task $task) use ($calculator): void {
            if ($task->status === Task::STATUS_COMPLETED) {
                $task->setAttribute('actual_hours_display', $calculator->actualHoursForTask($task));
            }
        });
        return view('customer.requests', [
            'tasks' => $tasks,
            'estimates' => $tasks->getCollection()->mapWithKeys(fn (Task $task) => [$task->id => $calculator->customerEstimate($task)]),
            'filters' => compact('status', 'sort', 'search'),
        ]);
    }


}
