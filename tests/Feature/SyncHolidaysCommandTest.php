<?php

namespace Tests\Feature;

use App\Models\Holiday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncHolidaysCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.indonesian_holidays.url' => 'https://api-harilibur.pages.dev/api']);
    }

    public function test_it_syncs_primary_cloudflare_rows_without_duplicates(): void
    {
        Http::fake([
            'api-harilibur.pages.dev/api*' => Http::response([
                ['holiday_date' => '2026-05-01', 'holiday_name' => 'Hari Buruh', 'is_national_holiday' => true],
                ['holiday_date' => '2026-08-17', 'holiday_name' => 'Hari Kemerdekaan', 'is_national_holiday' => true],
                ['holiday_date' => '2026-08-18', 'holiday_name' => 'Hari Daerah', 'is_national_holiday' => false],
            ]),
        ]);

        $this->artisan('holidays:sync 2026')
            ->expectsOutput('2 tanggal libur berhasil disinkronkan untuk tahun 2026 dari Cloudflare Pages.')
            ->assertExitCode(0);

        $this->assertSame(2, Holiday::count());
        $this->assertDatabaseHas('holidays', [
            'holiday_date' => '2026-05-01',
            'description' => 'Hari Buruh',
        ]);

        $this->artisan('holidays:sync 2026')->assertExitCode(0);
        $this->assertSame(2, Holiday::count());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api-harilibur.pages.dev/api')
            && str_contains($request->url(), 'year=2026'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'raw.githubusercontent.com'));
    }

    public function test_it_uses_github_calendar_fallback_and_filters_by_year_and_holiday_flag(): void
    {
        Http::fake([
            'api-harilibur.pages.dev/api*' => Http::response(['error' => 'temporarily unavailable'], 503),
            'raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json' => Http::response([
                '2025-12-25' => ['holiday' => true, 'summary' => ['Natal 2025']],
                '2026-01-01' => ['holiday' => true, 'summary' => ['Tahun Baru', 'Libur Nasional']],
                '2026-02-19' => ['holiday' => false, 'summary' => ['Perayaan']],
                '2027-01-01' => ['holiday' => true, 'summary' => ['Tahun Baru 2027']],
            ]),
        ]);

        $this->artisan('holidays:sync 2026')
            ->expectsOutput('1 tanggal libur berhasil disinkronkan untuk tahun 2026 dari GitHub fallback.')
            ->assertExitCode(0);

        $this->assertSame(1, Holiday::count());
        $this->assertDatabaseHas('holidays', [
            'holiday_date' => '2026-01-01',
            'description' => 'Tahun Baru; Libur Nasional',
        ]);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api-harilibur.pages.dev/api'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json'));
    }
}
