<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassificationEstimate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WorkHourController extends Controller
{
    private const CLASSIFICATIONS = [
        'minor' => 'Minor',
        'standar' => 'Standar',
        'besar' => 'Besar',
    ];

    public function index(): View
    {
        $hours = ClassificationEstimate::hoursMap();
        $durations = collect($hours)->map(function (float $totalHours): array {
            $totalMinutes = (int) round($totalHours * 60);

            return ['hours' => intdiv($totalMinutes, 60), 'minutes' => $totalMinutes % 60];
        })->all();

        return view('admin.work-hours.index', [
            'classifications' => self::CLASSIFICATIONS,
            'durations' => $durations,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'durations' => ['required', 'array'],
            'durations.minor.hours' => ['required', 'integer', 'min:0', 'max:10000'],
            'durations.minor.minutes' => ['required', 'integer', 'between:0,59'],
            'durations.standar.hours' => ['required', 'integer', 'min:0', 'max:10000'],
            'durations.standar.minutes' => ['required', 'integer', 'between:0,59'],
            'durations.besar.hours' => ['required', 'integer', 'min:0', 'max:10000'],
            'durations.besar.minutes' => ['required', 'integer', 'between:0,59'],
        ], [
            'durations.*.*.required' => 'Jam dan menit untuk setiap klasifikasi wajib diisi.',
            'durations.*.*.integer' => 'Jam dan menit harus berupa bilangan bulat.',
            'durations.*.*.between' => 'Menit harus antara 0 sampai 59.',
            'durations.*.*.max' => 'Estimasi tidak boleh melebihi 10.000 jam.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach (self::CLASSIFICATIONS as $classification => $label) {
                $duration = $request->input('durations.'.$classification, []);
                $totalMinutes = ((int) ($duration['hours'] ?? 0) * 60) + (int) ($duration['minutes'] ?? 0);
                if ($totalMinutes < 1) {
                    $validator->errors()->add('durations.'.$classification.'.hours', 'Estimasi harus lebih dari 0 menit.');
                }
                if ($totalMinutes > 600000) {
                    $validator->errors()->add('durations.'.$classification.'.hours', 'Estimasi tidak boleh melebihi 10.000 jam.');
                }
            }
        });

        $validated = $validator->validate();

        DB::transaction(function () use ($validated): void {
            foreach (self::CLASSIFICATIONS as $classification => $label) {
                ClassificationEstimate::query()->updateOrCreate(
                    ['classification' => $classification],
                    ['hours' => $validated['durations'][$classification]['hours'] + ($validated['durations'][$classification]['minutes'] / 60)],
                );
            }
        });
        Cache::forget('classification_estimates.hours');

        return back()->with('success', 'Pengaturan jam klasifikasi berhasil disimpan.');
    }
}
