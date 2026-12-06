<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('guestbook:clear-ips')->monthly();
Schedule::command('admin:clear-invites')->monthly();
Schedule::command('tmp:cleanup --minutes=10')->everyFiveMinutes();
