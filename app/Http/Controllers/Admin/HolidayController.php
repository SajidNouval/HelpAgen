<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command as ConsoleCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        return view('admin.holidays.index', ['holidays' => Holiday::query()->orderBy('holiday_date')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:holidays,holiday_date'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'holiday_date.required' => 'Tanggal libur wajib diisi.',
            'holiday_date.unique' => 'Tanggal tersebut sudah terdaftar sebagai hari libur.',
            'description.required' => 'Keterangan wajib diisi.',
        ]);

        Holiday::create($validated);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', Rule::unique('holidays', 'holiday_date')->ignore($holiday->id)],
            'description' => ['required', 'string', 'max:255'],
        ], ['description.required' => 'Keterangan wajib diisi.']);

        $holiday->update($validated);

        return back()->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function sync(): RedirectResponse
    {
        $year = CarbonImmutable::now(config('app.timezone'))->year;
        $exitCode = Artisan::call('holidays:sync', ['year' => $year]);
        $output = trim(Artisan::output());

        return $exitCode === ConsoleCommand::SUCCESS
            ? back()->with('success', $output)
            : back()->with('error', $output ?: 'Sinkronisasi hari libur gagal.');
    }
}
