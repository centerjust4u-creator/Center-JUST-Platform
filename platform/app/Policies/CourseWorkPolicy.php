<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\User;

/** Questions, exams and results: administrators work on every course, instructors only on their own. */
abstract class CourseWorkPolicy
{
    protected function works(User $user, Permission ...$any): bool
    {
        return $user->canAny($any) && ($user->can(Permission::ManageCourses) || $user->teaches());
    }

    protected function worksOn(User $user, Course $course, Permission ...$any): bool
    {
        return $this->works($user, ...$any)
            && ($user->can(Permission::ManageCourses) || $course->instructors()->whereKey($user->instructor->getKey())->exists());
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
