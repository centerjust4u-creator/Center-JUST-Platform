<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class ChapterPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageAcademicStructure];

    protected const CHANGE = [Permission::ManageAcademicStructure];

    public function delete(User $user): bool
    {
        return $user->canAny(self::CHANGE);
    }
}
