<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\User;

/** The super administrator is allowed everything before these rules are asked. */
class CoursePolicy
{
    public function view(?User $user, Course $course): bool
    {
        return $course->isPublic() || ($user && $this->manageContent($user, $course));
    }

    /** Title, price, dates and publication. */
    public function update(User $user, Course $course): bool
    {
        return $user->can(Permission::ManageCourses);
    }

    /** Lectures and materials: academic administrators everywhere, instructors only in their own courses. */
    public function manageContent(User $user, Course $course): bool
    {
        if ($user->can(Permission::ManageCourses)) {
            return true;
        }

        return $user->can(Permission::ManageLearningContent)
            && $user->instructor !== null
            && $course->instructors()->whereKey($user->instructor->getKey())->exists();
    }
}
