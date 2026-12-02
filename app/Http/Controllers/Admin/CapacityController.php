<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\View\View;

class CapacityController extends Controller
{
    public function index(): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $monthStart = $now->startOfMonth();
        $monthEnd = $now->endOfMonth();
        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => substr((string) $date, 0, 10))
            ->all();
        $workingDays = collect(CarbonPeriod::create($monthStart, $monthEnd))
            ->filter(fn (CarbonImmutable $date) => $date->isWeekday() && ! in_array($date->toDateString(), $holidayDates, true))
            ->count();

        return view('admin.capacity.index', [
            'staff' => User::query()->where('role', 'staff')->with('category')->orderBy('name')->get(),
            'monthLabel' => $now->translatedFormat('F Y'),
            'workingDays' => $workingDays,
            'monthlyHours' => $workingDays * 8,
        ]);
    }
}