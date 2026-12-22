<?php

namespace App\Policies;

use App\Models\User;

/**
 * Who may open and change something in the administration pages. Nothing is deleted there by default: it is hidden or archived.
 *
 * The super administrator is allowed everything before these rules are asked.
 */
abstract class AdministrationPolicy
{
    /** Any one of these permissions is enough to look. */
    protected const VIEW = [];

    /** Any one of these permissions is enough to add and change. */
    protected const CHANGE = [];

    public function viewAny(User $user): bool
    {
        return $user->canAny(static::VIEW);
    }

    public function view(User $user): bool
    {
        return $user->canAny(static::VIEW);
    }

    public function create(User $user): bool
    {
        return $user->canAny(static::CHANGE);
    }

    public function update(User $user): bool
    {
        return $user->canAny(static::CHANGE);
    }

    public function reorder(User $user): bool
    {
        return $user->canAny(static::CHANGE);
    }

    public function delete(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
