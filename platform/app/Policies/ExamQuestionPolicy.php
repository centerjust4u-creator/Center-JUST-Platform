<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ExamQuestion;
use App\Models\User;

/** Whoever may change the exam. The page itself checks that it is still a draft. */
class ExamQuestionPolicy extends CourseWorkPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->works($user, Permission::ManageExams);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ExamQuestion $question): bool
    {
        return $user->can('update', $question->exam);
    }

    public function delete(User $user, ExamQuestion $question): bool
    {
        return $this->update($user, $question);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function reorder(User $user): bool
    {
        return $this->viewAny($user);
    }
}
