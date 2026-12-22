<?php

use App\Models\ExamAttempt;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// The hosting only has to run "php artisan schedule:run" every minute; this sends the waiting emails.
// Use Schedule::call, not Schedule::command: Hostinger web hosting does not let PHP start other programs.
Schedule::call(fn () => Artisan::call('queue:work --stop-when-empty --tries=5 --backoff=60 --max-time=50'))
    ->name('send-waiting-emails')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => ExamAttempt::submitExpired())->name('hand-in-finished-exams')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Artisan::call('auth:clear-resets'))->name('clear-old-password-links')->daily();
Schedule::call(fn () => VideoAsset::deleteAbandoned())->name('delete-unfinished-videos')->daily();
