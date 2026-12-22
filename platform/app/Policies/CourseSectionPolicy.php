<?php

namespace App\Policies;

use App\Models\CourseSection;
use App\Models\User;

class CourseSectionPolicy extends CourseContentPolicy
{
    public function view(User $user, CourseSection $section): bool
    {
        return $this->update($user, $section);
    }

    public function delete(User $user, CourseSection $section): bool
    {
        return $this->update($user, $section);
    }
}
