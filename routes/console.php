<?php

use App\Support\DailyTasks;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('expenses:generate-recurring', function () {
    $result = DailyTasks::run();
    $this->info("Created {$result['created']} recurring expense(s).");
    if ($result['reminded']) {
        $this->info("Sent reminder for {$result['reminded']} due bill(s).");
    }
})->purpose('Record due auto-create recurring expenses and remind admins about due bills');

Schedule::command('expenses:generate-recurring')->dailyAt('00:10');
