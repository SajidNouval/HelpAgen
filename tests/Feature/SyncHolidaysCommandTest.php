<?php

namespace Tests\Feature;

use App\Models\Holiday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncHolidaysCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_syncs_indonesian_holidays_from_the_api(): void
    {
        Http::fake([
            'indonesian-holidays.ahrulsyamil.com/holidays/2026' => Http::response([
                'meta' => ['count' => 2, 'year' => 2026],
                'data' => [
                    ['date' => '2026-05-01', 'name' => 'Hari Buruh', 'type' => 'national_holiday'],
                    ['date' => '2026-05-01', 'name' => 'Cuti Bersama', 'type' => 'joint_leave'],
                    ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan', 'type' => 'national_holiday'],
                ],
            ]),
        ]);

        $this->artisan('holidays:sync 2026')
            ->expectsOutput('2 tanggal libur berhasil disinkronkan untuk tahun 2026.')
            ->assertExitCode(0);

        $this->assertSame(2, Holiday::count());
        $this->assertDatabaseHas('holidays', [
            'holiday_date' => '2026-05-01',
            'description' => 'Hari Buruh; Cuti Bersama',
        ]);
    }
}
