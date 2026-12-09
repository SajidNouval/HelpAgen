<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command as ConsoleCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($timezone);
        $year = (int) request()->query('year', $now->year);
        $month = (int) request()->query('month', $now->month);
        if ($year < 2000 || $year > 2200 || $month < 1 || $month > 12) {
            $year = $now->year;
            $month = $now->month;
        }

        $calendarMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);
        // The admin calendar follows the Indonesian Sunday-to-Saturday week.
        $calendarStart = $calendarMonth->startOfWeek(CarbonImmutable::SUNDAY);
        $calendarEnd = $calendarMonth->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);
        $calendarDays = [];
        for ($date = $calendarStart; $date->lte($calendarEnd); $date = $date->addDay()) {
            $calendarDays[] = $date;
        }

        $search = trim((string) $request->query('q', ''));
        $listYear = $request->query('list_year');
        $listYear = is_numeric($listYear) && (int) $listYear >= 2000 && (int) $listYear <= 2200
            ? (int) $listYear
            : null;
        $holidayQuery = Holiday::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('description', 'like', '%'.$search.'%')
                ->orWhere('holiday_date', 'like', '%'.$search.'%')))
            ->when($listYear !== null, fn ($query) => $query->whereYear('holiday_date', $listYear));

        return view('admin.holidays.index', [
            'holidays' => $holidayQuery->orderBy('holiday_date')->paginate(15)->withQueryString(),
            'holidayYears' => Holiday::query()->selectRaw('YEAR(holiday_date) as year')->distinct()->orderBy('year')->pluck('year'),
            'filters' => compact('search', 'listYear'),
            'calendarMonth' => $calendarMonth,
            'calendarDays' => $calendarDays,
            'calendarHolidays' => Holiday::query()
                ->whereBetween('holiday_date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
                ->get()
                ->keyBy(fn (Holiday $holiday) => $holiday->holiday_date->toDateString()),
        ]);
    }

    public function store(Request $request, WorkHourCalculator $calculator): RedirectResponse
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
        $calculator->rescheduleAllStaffQueues();

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, Holiday $holiday, WorkHourCalculator $calculator): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', Rule::unique('holidays', 'holiday_date')->ignore($holiday->id)],
            'description' => ['required', 'string', 'max:255'],
        ], ['description.required' => 'Keterangan wajib diisi.']);

        $holiday->update($validated);
        $calculator->rescheduleAllStaffQueues();

        return back()->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday, WorkHourCalculator $calculator): RedirectResponse
    {
        $holiday->delete();
        $calculator->rescheduleAllStaffQueues();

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
