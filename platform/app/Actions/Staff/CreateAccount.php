<?php

namespace App\Actions\Staff;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AccountReady;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Opens an account for someone else. They choose their own password from the email, so nobody here ever knows it. */
class CreateAccount
{
    /**
     * @param  array{name: string, email: string, phone: string, locale: string}  $details
     * @param  list<Role>  $roles
     */
    public function __invoke(array $details, array $roles, ?string $academicYearId = null): User
    {
        return DB::transaction(function () use ($details, $roles, $academicYearId) {
            $user = User::create([...$details, 'password' => Str::random(40)]);
            $user->assignRole($roles);
            if ($academicYearId) {
                $user->student()->create(['academic_year_id' => $academicYearId]);
            }
            $user->notify(AccountReady::for($user));

            return $user;
        });
    }
}
