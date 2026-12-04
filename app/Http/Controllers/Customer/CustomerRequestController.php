<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskActivityLogger;
use App\Services\WorkHourCalculator;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function index(Request $request, WorkHourCalculator $calculator): View
    {
        $customer = $request->user();
        $status = $request->query('status');
        $sort = $request->query('sort', 'newest') === 'oldest' ? 'oldest' : 'newest';
        $search = trim((string) $request->query('q', ''));

        $tasks = Task::query()
            ->whereHas('project', fn ($query) => $query->where('customer_id', $customer->id))
            ->with(['project.customer', 'category', 'staff', 'activityLogs.actor'])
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
        $categories = Category::query()->orderBy('name')->get();
        $presentEstimate = static function (array $estimate): array {
            $minHours = (float) $estimate['min_hours'];
            $maxHours = (float) $estimate['max_hours'];
            $minDate = $estimate['min_end_date']?->format('d/m/Y');
            $maxDate = $estimate['max_end_date']?->format('d/m/Y');

            return [
                'hours' => number_format($minHours, 0, ',', '.')
                    .($maxHours > $minHours ? '–'.number_format($maxHours, 0, ',', '.') : '')
                    .' jam',
                'dates' => $minDate
                    ? $minDate.($maxDate && $maxDate !== $minDate ? ' – '.$maxDate : '')
                    : 'Belum ada staff yang sesuai kategori ini',
                'staff_count' => $estimate['staff_count'],
            ];
        };
        $categoryEstimates = $categories->mapWithKeys(fn (Category $category) => [
            $category->id => [
                'minor' => $presentEstimate($calculator->previewCategoryEstimate($category, 'minor')),
                'major' => $presentEstimate($calculator->previewCategoryEstimate($category, 'major')),
            ],
        ]);

        return view('customer.requests', [
            'categories' => $categories,
            'categoryEstimates' => $categoryEstimates,
            'projects' => $customer->customerProjects()
                ->where('status', 'completed')
                ->orderBy('title')
                ->get(),
            'tasks' => $tasks,
            'estimates' => $tasks->getCollection()->mapWithKeys(fn (Task $task) => [$task->id => $calculator->customerEstimate($task)]),
            'filters' => compact('status', 'sort', 'search'),
            'newProgramSubmissionToken' => old('_submission_token_new', (string) Str::uuid()),
            'modificationSubmissionToken' => old('_submission_token_modification', (string) Str::uuid()),
        ]);
    }

    public function storeNewProgram(Request $request, TaskActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            '_submission_token_new' => ['required', 'uuid'],
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'classification' => ['required', Rule::in(['minor', 'major'])],
        ], [
            'category_id.required' => 'Silakan pilih kategori layanan.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
            'title.required' => 'Judul proyek wajib diisi.',
            'description.required' => 'Deskripsi wajib diisi.',
            'classification.required' => 'Silakan pilih klasifikasi tugas.',
            'classification.in' => 'Klasifikasi harus Minor atau Major.',
        ]);

        $submissionToken = $validated['_submission_token_new'];
        if (Task::query()->where('submission_token', $submissionToken)->exists()) {
            return back()->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        try {
            DB::transaction(function () use ($request, $validated, $activityLogger, $submissionToken): void {
            $hours = $validated['classification'] === 'minor' ? 80 : 240;
            $project = Project::create([
                'customer_id' => $request->user()->id,
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'status' => 'active',
            ]);

            $task = $project->tasks()->create([
                'category_id' => $validated['category_id'],
                'type' => 'new_program',
                'classification' => $validated['classification'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'estimated_hours' => $hours,
                'remaining_hours' => $hours,
                'status' => Task::STATUS_PENDING,
                'submission_token' => $submissionToken,
            ]);

            $activityLogger->record($task, $request->user(), 'submitted', 'Pengajuan proyek dibuat oleh customer.');
            });
        } catch (QueryException|ModelNotFoundException $exception) {
            if (! Task::query()->where('submission_token', $submissionToken)->exists()) {
                throw $exception;
            }

            return back()->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        return back()->with('success', 'Pengajuan proyek baru berhasil dikirim dan menunggu peninjauan admin.');
    }

    public function storeModification(Request $request, TaskActivityLogger $activityLogger): RedirectResponse
    {
        $customerId = $request->user()->id;
        $validated = $request->validate([
            '_submission_token_modification' => ['required', 'uuid'],
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')
                    ->where('customer_id', $customerId)
                    ->where('status', 'completed'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'classification' => ['required', Rule::in(['minor', 'major'])],
        ], [
            'project_id.required' => 'Silakan pilih proyek yang akan dimodifikasi.',
            'project_id.exists' => 'Pilih proyek milik Anda yang sudah benar-benar selesai.',
            'title.required' => 'Judul modifikasi wajib diisi.',
            'description.required' => 'Deskripsi wajib diisi.',
            'classification.required' => 'Silakan pilih klasifikasi tugas.',
            'classification.in' => 'Klasifikasi harus Minor atau Major.',
        ]);

        $submissionToken = $validated['_submission_token_modification'];
        if (Task::query()->where('submission_token', $submissionToken)->exists()) {
            return back()->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        try {
            DB::transaction(function () use ($validated, $customerId, $request, $activityLogger, $submissionToken): void {
            $project = Project::query()
                ->where('customer_id', $customerId)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->findOrFail($validated['project_id']);
            $hours = $validated['classification'] === 'minor' ? 80 : 240;

            $project->update(['status' => 'active']);
            $task = $project->tasks()->create([
                'category_id' => $project->category_id,
                'type' => 'modification',
                'classification' => $validated['classification'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'estimated_hours' => $hours,
                'remaining_hours' => $hours,
                'status' => Task::STATUS_PENDING,
                'submission_token' => $submissionToken,
            ]);

            $activityLogger->record($task, $request->user(), 'submitted', 'Pengajuan modifikasi dibuat oleh customer.');
            });
        } catch (QueryException|ModelNotFoundException $exception) {
            if (! Task::query()->where('submission_token', $submissionToken)->exists()) {
                throw $exception;
            }

            return back()->with('info', 'Pengajuan ini sudah diterima dan tidak dibuat ulang.');
        }

        return back()->with('success', 'Pengajuan modifikasi berhasil dikirim dan menunggu peninjauan admin.');
    }
}
