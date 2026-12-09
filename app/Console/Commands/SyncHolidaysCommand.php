<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use App\Services\WorkHourCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class SyncHolidaysCommand extends Command
{
    private const FALLBACK_URL = 'https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json';

    protected $signature = 'holidays:sync {year? : Tahun hari libur yang akan disinkronkan}';

    protected $description = 'Sinkronkan hari libur nasional Indonesia dari API';

    public function handle(WorkHourCalculator $calculator): int
    {
        $year = (int) ($this->argument('year') ?: CarbonImmutable::now(config('app.timezone'))->year);

        if ($year < 2000 || $year > 2200) {
            $this->error('Tahun harus berada di antara 2000 dan 2200.');

            return self::INVALID;
        }

        $primaryUrl = rtrim((string) config('services.indonesian_holidays.url'), '/');
        $source = 'Cloudflare Pages';

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->retry(1, 250)
                ->get($primaryUrl, ['year' => $year])
                ->throw();

            $holidays = $this->normalizePrimaryResponse($response->json(), $year);
            if ($holidays === []) {
                throw new \UnexpectedValueException("API Cloudflare tidak memberikan hari libur nasional tahun {$year}.");
            }
        } catch (Throwable $primaryException) {
            $this->warn('Endpoint Cloudflare gagal; mencoba sumber cadangan GitHub.');

            try {
                $response = Http::acceptJson()
                    ->timeout(20)
                    ->retry(2, 500)
                    ->get(self::FALLBACK_URL)
                    ->throw();

                $holidays = $this->normalizeFallbackResponse($response->json(), $year);
                if ($holidays === []) {
                    throw new \UnexpectedValueException("Data cadangan tidak memiliki hari libur untuk tahun {$year}.");
                }

                $source = 'GitHub fallback';
            } catch (Throwable $fallbackException) {
                $this->error('Sinkronisasi hari libur gagal. Cloudflare: '.$primaryException->getMessage());
                $this->error('GitHub fallback: '.$fallbackException->getMessage());

                return self::FAILURE;
            }
        }

        $timestamp = now();
        $rows = [];
        foreach ($holidays as $date => $descriptions) {
            $rows[] = [
                'holiday_date' => $date,
                'description' => implode('; ', array_values(array_unique(array_filter($descriptions)))),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        Holiday::query()->upsert($rows, ['holiday_date'], ['description', 'updated_at']);
        $calculator->rescheduleAllStaffQueues();

        $this->info(count($rows)." tanggal libur berhasil disinkronkan untuk tahun {$year} dari {$source}.");

        return self::SUCCESS;
    }

    /**
     * @return array<string, list<string>>
     */
    private function normalizePrimaryResponse(mixed $payload, int $year): array
    {
        if (! is_array($payload)) {
            throw new \UnexpectedValueException('Format respons utama bukan JSON array.');
        }

        if (isset($payload['data']) && is_array($payload['data'])) {
            $payload = $payload['data'];
        }

        $byDate = [];
        foreach ($payload as $holiday) {
            if (! is_array($holiday) || ! $this->isTrue($holiday['is_national_holiday'] ?? false)) {
                continue;
            }

            $date = $this->dateForYear($holiday['holiday_date'] ?? null, $year);
            $name = trim((string) ($holiday['holiday_name'] ?? ''));
            if ($date === null || $name === '') {
                continue;
            }

            $byDate[$date][] = $name;
        }

        return $byDate;
    }

    /**
     * @return array<string, list<string>>
     */
    private function normalizeFallbackResponse(mixed $payload, int $year): array
    {
        if (! is_array($payload)) {
            throw new \UnexpectedValueException('Format kalender cadangan bukan JSON object.');
        }

        $byDate = [];
        foreach ($payload as $dateKey => $holiday) {
            $date = $this->dateForYear($dateKey, $year);
            if ($date === null || ! is_array($holiday) || ! $this->isTrue($holiday['holiday'] ?? false)) {
                continue;
            }

            $summary = $holiday['summary'] ?? [];
            $summaries = is_array($summary) ? $summary : [$summary];
            $description = implode('; ', array_filter(array_map(
                fn ($item) => trim((string) $item),
                $summaries,
            )));

            if ($description !== '') {
                $byDate[$date][] = $description;
            }
        }

        return $byDate;
    }

    private function dateForYear(mixed $value, int $year): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }

        return (int) substr($date, 0, 4) === $year ? $date : null;
    }

    private function isTrue(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
