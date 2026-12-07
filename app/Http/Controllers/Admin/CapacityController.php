<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class CapacityController extends Controller
{
    public function index(WorkHourCalculator $calculator): View
    {
        $now = CarbonImmutable::now(config('app.timezone'));
        $monthlyHours = $calculator->getMonthlyEffectiveHours($now->month, $now->year);

        return view('admin.capacity.index', [
            'staff' => User::query()->where('role', 'staff')->with('categories')->orderBy('name')->get(),
            'monthLabel' => $now->locale('id')->translatedFormat('F Y'),
            'workingDays' => (int) ($monthlyHours / 8),
            'monthlyHours' => $monthlyHours,
        ]);
    }
}
