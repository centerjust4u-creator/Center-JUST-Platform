<?php

use Illuminate\Support\Facades\Schedule;

// The hosting only has to run "php artisan schedule:run" every minute; this sends the waiting emails.
Schedule::command('queue:work --stop-when-empty --tries=5 --backoff=60 --max-time=50')
    ->everyMinute()->withoutOverlapping(5);
Schedule::command('auth:clear-resets')->daily();
