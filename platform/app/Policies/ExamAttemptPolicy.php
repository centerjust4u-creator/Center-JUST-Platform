<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ExamAttempt;
use App\Models\User;

/** What staff may do with the students' papers. A student's own paper is checked by ExamController. */
class ExamAttemptPolicy extends CourseWorkPolicy
{
    private const VIEW = [Permission::ViewResults, Permission::GradeExams];

    public function viewAny(User $user): bool
    {
        return $this->works($user, ...self::VIEW);
    }

    public function view(User $user, ExamAttempt $attempt): bool
    {
        return $this->worksOn($user, $attempt->exam->course, ...self::VIEW);
    }

    public function grade(User $user, ExamAttempt $attempt): bool
    {
        return $this->worksOn($user, $attempt->exam->course, Permission::GradeExams);
    }

    public function cancel(User $user, ExamAttempt $attempt): bool
    {
        return $this->worksOn($user, $attempt->exam->course, Permission::ManageExams);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ExamAttempt $attempt): bool
    {
        return false;
    }

    public function delete(User $user, ExamAttempt $attempt): bool
    {
        return false;
    }
}
