<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/** The list of all videos. Instructors reach theirs through the lecture. */
class VideoAssetPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageCourses];

    protected const CHANGE = [];

    public function delete(User $user): bool
    {
        return $user->can(Permission::ManageCourses);
    }
}
