<?php

use App\Models\Announcement;
use App\Models\BackupLog;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Notice;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// The hosting only has to run "php artisan schedule:run" every minute; this sends the waiting emails.
// Use Schedule::call, not Schedule::command: Hostinger web hosting does not let PHP start other programs.
Schedule::call(fn () => Artisan::call('queue:work --stop-when-empty --tries=5 --backoff=60 --max-time=50'))
    ->name('send-waiting-emails')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => ExamAttempt::submitExpired())->name('hand-in-finished-exams')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => ExamAttempt::announceResults())->name('tell-about-results')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Announcement::sendDue())->name('send-planned-announcements')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Notice::sendWaitingEmails())->name('send-notice-emails')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Enrollment::remindBeforeEnd())->name('remind-before-access-ends')->dailyAt('10:00')->timezone(config('app.display_timezone'));
Schedule::call(fn () => BackupLog::make())->name('copy-the-database')->dailyAt('03:30')->timezone(config('app.display_timezone'));
Schedule::call(fn () => Artisan::call('auth:clear-resets'))->name('clear-old-password-links')->daily();
Schedule::call(fn () => VideoAsset::deleteAbandoned())->name('delete-unfinished-videos')->daily();
