<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    use ProfileValidationRules;

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): void
    {
        $data = Validator::make($input, [
            ...$this->profileRules($user),
            'academic_year_id' => $user->student ? $this->yearRules() : ['exclude'],
        ])->validateWithBag('profile');

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        DB::transaction(function () use ($user, $data) {
            $user->save();
            $user->student?->update(['academic_year_id' => $data['academic_year_id']]);
        });

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
    }
}
