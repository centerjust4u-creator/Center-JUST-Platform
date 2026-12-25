<?php

namespace App\Filament\Support;

use App\Models\Student;
use App\Models\User;
use App\Notifications\AccountReady;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;

/** Buttons shared by the student and staff pages. */
class AccountActions
{
    public static function activation(): Action
    {
        $active = fn (User|Student $record) => self::user($record)->deactivated_at === null;

        return Action::make('activation')
            ->label(fn ($record) => $active($record) ? __('Deactivate') : __('Activate again'))
            ->icon(fn ($record) => $active($record) ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->color(fn ($record) => $active($record) ? 'danger' : 'success')
            ->authorize('update')
            ->visible(fn ($record) => ! self::user($record)->is(auth()->user()))
            ->requiresConfirmation()
            ->modalDescription(fn ($record) => $active($record)
                ? __('This person is signed out and cannot sign in until you activate the account again. Nothing is deleted.')
                : __('This person can sign in again.'))
            ->action(fn ($record) => self::user($record)->setActive(! $active($record)))
            ->successNotificationTitle(__('Account updated'));
    }

    public static function invitation(): Action
    {
        return Action::make('invitation')->label(__('Send a password link'))->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->authorize('update')
            ->visible(fn ($record) => self::user($record)->deactivated_at === null)
            ->requiresConfirmation()
            ->modalDescription(fn ($record) => __('An email goes to :email with a link to choose a new password.', ['email' => self::user($record)->email]))
            ->action(function ($record, Action $action) {
                $user = self::user($record);
                $sent = RateLimiter::attempt('password-link:'.$user->id, 1, fn () => $user->notify(AccountReady::for($user)), 60);
                if (! $sent) {
                    $action->failureNotificationTitle(__('A link was sent less than a minute ago. Please wait.'))->failure();
                    $action->halt();
                }
            })
            ->successNotificationTitle(__('The email is on its way'));
    }

    /** For a member of staff who has lost their phone. */
    public static function resetTwoStep(): Action
    {
        return Action::make('resetTwoStep')->label(__('Turn off two-step sign-in'))->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
            ->authorize('update')
            ->visible(fn (User $record) => $record->hasEnabledTwoFactorAuthentication() && ! $record->is(auth()->user()))
            ->requiresConfirmation()
            ->modalDescription(__('Only for someone who has lost their phone. First make sure that it is really them who asks, for example by calling them. Their password alone opens the account until they turn it on again.'))
            ->action(fn (User $record) => $record->resetTwoStep())
            ->successNotificationTitle(__('Account updated'));
    }

    public static function state(User $user): string
    {
        return match (true) {
            $user->deactivated_at !== null => __('Deactivated'),
            $user->email_verified_at === null => __('Email not confirmed'),
            default => __('Active'),
        };
    }

    public static function color(User $user): string
    {
        return match (true) {
            $user->deactivated_at !== null => 'danger',
            $user->email_verified_at === null => 'warning',
            default => 'success',
        };
    }

    private static function user(User|Student $record): User
    {
        return $record instanceof User ? $record : $record->user;
    }
}
