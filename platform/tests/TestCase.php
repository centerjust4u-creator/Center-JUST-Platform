<?php

namespace Tests;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Every test starts with the real roles, academic years and courses. */
    protected bool $seed = true;

    protected function student(array $details = []): User
    {
        $user = User::factory()->create($details);
        $user->student()->create(['academic_year_id' => AcademicYear::firstWhere('slug', 'second-year')->id]);

        return $user->assignRole(Role::Student)->refresh();
    }

    protected function staff(Role $role): User
    {
        return User::factory()->create()->assignRole($role)->refresh();
    }
}
