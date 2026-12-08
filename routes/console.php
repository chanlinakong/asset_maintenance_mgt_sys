<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('maintenance:check-schedules')
    ->dailyAt('07:00')
    ->withoutOverlapping();
//This prevents another instance of the command from starting while the previous execution is still running. Your production server must still execute Laravel's scheduler every minute.