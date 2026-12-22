<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Password;

/** Invites a person whose account was opened by the center to choose a password. */
class AccountReady extends ResetPassword
{
    public static function for(User $user): self
    {
        return new self(Password::broker()->createToken($user));
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your CENTER JUST account is ready'))
            ->line(__('CENTER JUST has opened an account for you. Choose your password to start using it.'))
            ->action(__('Choose my password'), $url)
            ->line(__('The button works for :count minutes. After that, press "Forgot your password?" on the sign-in page to get a new one.', [
                'count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]));
    }
}
