<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Sections, lectures and materials: whoever may change the content of their course may change them. */
abstract class CourseContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([Permission::ManageCourses, Permission::ManageLearningContent]);
    }

    /** The page itself checks the course, because there is no record yet. */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function reorder(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->manages($user, $record->course);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    protected function manages(User $user, Course $course): bool
    {
        return $user->can('manageContent', $course);
    }
}
