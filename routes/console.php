<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sat:blacklist:update')->dailyAt('06:00');
Schedule::command('microsip:sync-concepts', ['--all'])->dailyAt('04:00');
//Schedule::command('drive:detect-zips')->everyMinute();
Schedule::command('microsip:sync-companies')->everyFiveMinutes();
Schedule::command('microsip:sync-concepts')->everyFiveMinutes();
Schedule::command('companies:deactivate')->everyFifteenMinutes();
Schedule::command('internal-bills:sync-status')->everyMinute();
Schedule::command('app:process-bank-uploads')->everyMinute()->withoutOverlapping();
Schedule::command('microsip:daily-sales')->dailyAt('06:01')->withoutOverlapping();
