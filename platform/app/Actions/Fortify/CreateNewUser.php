<?php

namespace App\Actions\Fortify;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/** Public registration only ever creates students. Staff accounts are made by the administrator. */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        $data = Validator::make($input, [
            ...$this->profileRules(),
            'academic_year_id' => $this->yearRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'locale' => app()->getLocale(),
            ]);
            $user->student()->create(['academic_year_id' => $data['academic_year_id']]);
            $user->assignRole(Role::Student);

            return $user;
        });
    }
}
