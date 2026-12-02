<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class SyncHolidays extends Command
{
    protected $signature = 'holidays:sync {year? : Tahun hari libur yang akan disinkronkan}';

    protected $description = 'Sinkronkan hari libur nasional Indonesia dari API';

    public function handle(): int
    {
        $year = (int) ($this->argument('year') ?: CarbonImmutable::now(config('app.timezone'))->year);

        if ($year < 2000 || $year > 2200) {
            $this->error('Tahun harus berada di antara 2000 dan 2200.');

            return self::INVALID;
        }

        $baseUrl = rtrim((string) config('services.indonesian_holidays.url'), '/');

        try {
            $response = Http::acceptJson()
                ->timeout(20)
                ->retry(2, 500)
                ->get("{$baseUrl}/holidays/{$year}")
                ->throw();

            $holidays = $response->json('data');
            if (! is_array($holidays)) {
                throw new \UnexpectedValueException('Format data API hari libur tidak valid.');
            }

            $byDate = [];
            foreach ($holidays as $holiday) {
                if (! is_array($holiday) || empty($holiday['date']) || empty($holiday['name'])) {
                    continue;
                }

                $date = (string) $holiday['date'];
                if (! CarbonImmutable::hasFormat($date, 'Y-m-d') || CarbonImmutable::parse($date)->year !== $year) {
                    continue;
                }

                $byDate[$date][] = trim((string) $holiday['name']);
            }

            if ($byDate === []) {
                throw new \UnexpectedValueException("API tidak mengembalikan hari libur untuk tahun {$year}.");
            }

            $timestamp = now();
            $rows = [];
            foreach ($byDate as $date => $names) {
                $rows[] = [
                    'holiday_date' => $date,
                    'description' => implode('; ', array_unique(array_filter($names))),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            Holiday::query()->upsert($rows, ['holiday_date'], ['description', 'updated_at']);

            $this->info(count($rows)." tanggal libur berhasil disinkronkan untuk tahun {$year}.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Sinkronisasi hari libur gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
