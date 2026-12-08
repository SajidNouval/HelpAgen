<?php

namespace App\Http\Controllers;

use App\Models\ModuleDocument;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ModuleDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $documents = ModuleDocument::query()
            ->with('uploader')
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($search !== '', function ($query) use ($search, $request): void {
                $query->where(function ($query) use ($search, $request): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('original_name', 'like', '%'.$search.'%');
                    if ($request->user()->role === 'admin') {
                        $query->orWhereHas('uploader', fn ($uploader) => $uploader->where('name', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('module-documents.index', compact('documents', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'title.required' => 'Nama modul wajib diisi.',
            'file.required' => 'Pilih file PDF untuk diunggah.',
            'file.mimes' => 'File modul harus berformat PDF.',
            'file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $file = $validated['file'];
        $path = $file->store('module-documents', 'local');

        ModuleDocument::query()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
        ]);

        return to_route('module-documents.index')->with('success', 'Modul PDF berhasil diunggah.');
    }

    public function update(Request $request, ModuleDocument $moduleDocument): RedirectResponse
    {
        $this->authorizeDocument($request, $moduleDocument);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'title.required' => 'Nama modul wajib diisi.',
            'file.mimes' => 'File pengganti harus berformat PDF.',
            'file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $oldPath = $moduleDocument->file_path;
        $moduleDocument->title = $validated['title'];
        if (isset($validated['file'])) {
            $file = $validated['file'];
            $moduleDocument->file_path = $file->store('module-documents', 'local');
            $moduleDocument->original_name = $file->getClientOriginalName();
        }
        $moduleDocument->save();

        if ($oldPath !== $moduleDocument->file_path) {
            Storage::disk('local')->delete($oldPath);
        }

        return to_route('module-documents.index')->with('success', 'Modul berhasil diperbarui.');
    }

    public function destroy(Request $request, ModuleDocument $moduleDocument): RedirectResponse
    {
        $this->authorizeDocument($request, $moduleDocument);
        Storage::disk('local')->delete($moduleDocument->file_path);
        $moduleDocument->delete();

        return to_route('module-documents.index')->with('success', 'Modul berhasil dihapus.');
    }

    public function show(Request $request, ModuleDocument $moduleDocument): StreamedResponse
    {
        $this->authorizeDocument($request, $moduleDocument);
        abort_unless(Storage::disk('local')->exists($moduleDocument->file_path), 404);

        return Storage::disk('local')->response(
            $moduleDocument->file_path,
            $moduleDocument->original_name,
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }

    private function authorizeDocument(Request $request, ModuleDocument $document): void
    {
        $user = $request->user();
        if ($user->role === 'admin' || (int) $user->id === (int) $document->user_id) {
            return;
        }

        if ($user->role === 'staff') {
            $categoryIds = $user->categories()->pluck('categories.id');
            $canSeeFromTaskBoard = Task::query()
                ->where('module_document_id', $document->id)
                ->where(function ($query) use ($user, $categoryIds): void {
                    $query->where('staff_id', $user->id)
                        ->orWhere(function ($incoming) use ($categoryIds): void {
                            $incoming->whereNull('staff_id')
                                ->where('status', Task::STATUS_PENDING)
                                ->whereIn('category_id', $categoryIds);
                        });
                })
                ->exists();

            if ($canSeeFromTaskBoard) {
                return;
            }
        }

        abort(403);
    }
}
