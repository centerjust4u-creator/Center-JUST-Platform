<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    use ProfileValidationRules;

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): void
    {
        $changesEmail = Str::lower(trim((string) ($input['email'] ?? ''))) !== $user->email;
        $data = Validator::make($input, [
            ...$this->profileRules($user),
            // Whoever changes the address can take over the account, so an unlocked phone is not enough for it.
            'current_password' => $changesEmail ? ['required', 'string', 'current_password:web'] : ['exclude'],
        ], ['current_password.required' => __('Enter your password to change the email address.')])->validateWithBag('profile');

        // The academic year is not among them: it decides which courses a student sees, so only the center changes it.
        $user->updateDetails(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
    }
}
