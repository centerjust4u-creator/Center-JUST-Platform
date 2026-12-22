<?php

namespace App\Policies;

use App\Enums\Permission;

class SubjectPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageAcademicStructure];

    protected const CHANGE = [Permission::ManageAcademicStructure];
}
