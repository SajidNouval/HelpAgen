<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user();

        return view('customer.requests', [
            'categories' => Category::query()->orderBy('name')->get(),
            'projects' => $customer->customerProjects()
                ->where('status', 'completed')
                ->orderBy('title')
                ->get(),
            'tasks' => Task::query()
                ->whereHas('project', fn ($query) => $query->where('customer_id', $customer->id))
                ->with(['project', 'category', 'staff'])
                ->latest()
                ->get(),
        ]);
    }

    public function storeNewProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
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

        DB::transaction(function () use ($request, $validated): void {
            $hours = $validated['classification'] === 'minor' ? 80 : 240;
            $project = Project::create([
                'customer_id' => $request->user()->id,
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'status' => 'active',
            ]);

            $project->tasks()->create([
                'category_id' => $validated['category_id'],
                'type' => 'new_program',
                'classification' => $validated['classification'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'estimated_hours' => $hours,
                'remaining_hours' => $hours,
                'status' => Task::STATUS_PENDING,
            ]);
        });

        return back()->with('success', 'Pengajuan proyek baru berhasil dikirim dan menunggu peninjauan admin.');
    }

    public function storeModification(Request $request): RedirectResponse
    {
        $customerId = $request->user()->id;
        $validated = $request->validate([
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

        DB::transaction(function () use ($validated, $customerId): void {
            $project = Project::query()
                ->where('customer_id', $customerId)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->findOrFail($validated['project_id']);
            $hours = $validated['classification'] === 'minor' ? 80 : 240;

            $project->update(['status' => 'active']);
            $project->tasks()->create([
                'category_id' => $project->category_id,
                'type' => 'modification',
                'classification' => $validated['classification'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'estimated_hours' => $hours,
                'remaining_hours' => $hours,
                'status' => Task::STATUS_PENDING,
            ]);
        });

        return back()->with('success', 'Pengajuan modifikasi berhasil dikirim dan menunggu peninjauan admin.');
    }
}
