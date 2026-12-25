<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Student;
use App\Models\User;

class StudentPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ViewStudents, Permission::ManageStudents];

    protected const CHANGE = [Permission::ManageStudents];

    /** The account of someone who also works here is changed under "Staff", or whoever manages students could take it over. */
    public function update(User $user, ?Student $student = null): bool
    {
        return parent::update($user) && ! $student?->user->isStaff();
    }
}
