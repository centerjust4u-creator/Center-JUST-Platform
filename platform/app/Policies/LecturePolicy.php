<?php

namespace App\Policies;

use App\Models\Lecture;
use App\Models\User;

class LecturePolicy extends CourseContentPolicy
{
    /** Watching it: the people who work on the course, and students with access once it is open. */
    public function view(User $user, Lecture $lecture): bool
    {
        return $this->update($user, $lecture) || $this->study($user, $lecture);
    }

    /** Only a student's own viewing counts as progress. */
    public function study(User $user, Lecture $lecture): bool
    {
        return $lecture->isOpen() && (bool) $user->student?->canStudy($lecture->course);
    }

    public function delete(User $user, Lecture $lecture): bool
    {
        return $this->update($user, $lecture);
    }
}
