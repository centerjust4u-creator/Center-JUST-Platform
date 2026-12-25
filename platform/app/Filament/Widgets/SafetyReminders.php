<?php

namespace App\Filament\Widgets;

use App\Enums\Role;
use App\Filament\Pages\Backups;
use App\Models\BackupLog;
use Filament\Widgets\Widget;

/** What this person should do to keep the platform safe. Not shown when everything is done. */
class SafetyReminders extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'admin.safety-reminders';

    public static function canView(): bool
    {
        return self::reminders() !== [];
    }

    protected function getViewData(): array
    {
        return ['reminders' => self::reminders()];
    }

    /** @return list<array{title: string, text: string, link: string, url: string}> */
    private static function reminders(): array
    {
        $user = auth()->user();
        $reminders = [];
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $reminders[] = ['title' => __('Protect your account with two-step sign-in'), 'text' => __('Then nobody can open these pages with your password alone. You need your phone and about three minutes.'), 'link' => __('Turn it on'), 'url' => route('two-step')];
        }
        if ($user->hasRole(Role::SuperAdministrator) && BackupLog::isLate()) {
            $reminders[] = ['title' => __('There is no fresh copy of the database'), 'text' => __('The platform makes one every night. If this message stays until tomorrow, please ask for technical help.'), 'link' => __('Open the backups'), 'url' => Backups::getUrl()];
        }

        return $reminders;
    }
}
