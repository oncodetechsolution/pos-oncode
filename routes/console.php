<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

//these are commented since defined in console/kernel.php 
//also testing purpose
// Schedule::command('db:daily-backup')->dailyAt('02:00');
// Schedule::command('db:superadmin-backup')->dailyAt('2:00');

//testing purpose 
// Schedule::command('db:daily-backup')->everyMinute(); // For testing, change to dailyAt('02:00') later
// Schedule::command('db:superadmin-backup')->everyMinute();
