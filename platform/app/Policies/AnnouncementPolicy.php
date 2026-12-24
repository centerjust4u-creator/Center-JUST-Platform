<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Announcement;
use App\Models\User;

/** Administrators announce to anyone. Instructors announce to the students of their own courses, and see only what they wrote. */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageAnnouncements) || $user->teaches();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::ManageAnnouncements) || ($user->teaches() && $announcement->created_by === $user->getKey());
    }

    /** Only while nobody has received it. */
    public function delete(User $user, Announcement $announcement): bool
    {
        return $announcement->sent_at === null && $this->update($user, $announcement);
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
