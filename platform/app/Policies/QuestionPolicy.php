<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Question;
use App\Models\User;

/** Instructors share the questions of a subject with the others who teach it. */
class QuestionPolicy extends CourseWorkPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->works($user, Permission::ManageQuestions);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }

    public function update(User $user, Question $question): bool
    {
        return $this->viewAny($user) && Question::manageableBy($user)->whereKey($question->getKey())->exists();
    }

    /** The page offers this only for a question that no exam uses. */
    public function delete(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }
}
