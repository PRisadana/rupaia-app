<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('rupaia:purge-archived')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('rupaia:purge-expired-downloads')
    ->dailyAt('03:30')
    ->withoutOverlapping();
