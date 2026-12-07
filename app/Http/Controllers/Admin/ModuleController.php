<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        return view('admin.modules.index', ['modules' => Module::query()->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:modules,name']], [
            'name.required' => 'Nama modul wajib diisi.',
            'name.unique' => 'Nama modul sudah terdaftar.',
        ]);
        Module::create($validated);

        return back()->with('success', 'Modul berhasil ditambahkan.');
    }

    public function destroy(Module $module): RedirectResponse
    {
        $module->delete();

        return back()->with('success', 'Modul berhasil dihapus.');
    }
}
