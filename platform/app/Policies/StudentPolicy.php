<?php

namespace App\Policies;

use App\Enums\Permission;

class StudentPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ViewStudents, Permission::ManageStudents];

    protected const CHANGE = [Permission::ManageStudents];
}
