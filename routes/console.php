<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('media:clean-orphans')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('kss:backup')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('schoolpay:sync')->everyFifteenMinutes()->withoutOverlapping();
