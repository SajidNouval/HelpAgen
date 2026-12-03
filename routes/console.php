<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tasks:auto-deduct')
    ->hourlyAt(0)
    ->between('09:00', '16:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
