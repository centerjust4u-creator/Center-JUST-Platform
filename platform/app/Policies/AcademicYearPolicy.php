<?php

namespace App\Policies;

use App\Enums\Permission;

class AcademicYearPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageAcademicStructure];

    protected const CHANGE = [Permission::ManageAcademicStructure];
}
