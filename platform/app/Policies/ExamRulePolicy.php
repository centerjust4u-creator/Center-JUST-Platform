<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ExamRule;
use App\Models\User;

/** Whoever may change the exam. The page itself checks that it is still a draft. */
class ExamRulePolicy extends CourseWorkPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->works($user, Permission::ManageExams);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ExamRule $rule): bool
    {
        return $user->can('update', $rule->exam);
    }

    public function delete(User $user, ExamRule $rule): bool
    {
        return $this->update($user, $rule);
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
