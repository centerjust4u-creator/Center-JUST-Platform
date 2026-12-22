<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Exam;
use App\Models\User;

class ExamPolicy extends CourseWorkPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->works($user, Permission::ManageExams);
    }

    /** The form offers only courses the person works on. */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Exam $exam): bool
    {
        return $this->update($user, $exam);
    }

    public function update(User $user, Exam $exam): bool
    {
        return $this->worksOn($user, $exam->course, Permission::ManageExams);
    }

    /** The page offers this only for an exam that no student has started. */
    public function delete(User $user, Exam $exam): bool
    {
        return $this->update($user, $exam);
    }
}
