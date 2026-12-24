<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Inquiry;
use App\Models\User;

/** Support staff read and answer everything. Instructors only what concerns their own courses. */
class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageSupport) || $user->teaches();
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->can(Permission::ManageSupport)
            || ($user->teaches() && Inquiry::whereKey($inquiry->getKey())->aboutCoursesOf($user)->exists());
    }

    /** Answering, and marking as answered. */
    public function update(User $user, Inquiry $inquiry): bool
    {
        return $this->view($user, $inquiry);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Inquiry $inquiry): bool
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
