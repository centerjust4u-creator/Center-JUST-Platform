<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Enrollment;
use App\Models\User;

/** Who studies what. Instructors see it for their own courses only, and never change it. */
class EnrollmentPolicy
{
    private const VIEW = [Permission::ViewStudents, Permission::ManageStudents];

    public function viewAny(User $user): bool
    {
        return $user->canAny(self::VIEW) || $user->teaches();
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $user->canAny(self::VIEW) || ($user->teaches() && $enrollment->course()->taughtBy($user)->exists());
    }

    /** Giving, extending and stopping access. */
    public function create(User $user): bool
    {
        return $user->can(Permission::ManageStudents);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->can(Permission::ManageStudents);
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return false;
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
