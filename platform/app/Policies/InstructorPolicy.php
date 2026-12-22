<?php

namespace App\Policies;

use App\Enums\Permission;

class InstructorPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageInstructors];

    protected const CHANGE = [Permission::ManageInstructors];
}
