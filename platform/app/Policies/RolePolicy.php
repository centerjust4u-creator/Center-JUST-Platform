<?php

namespace App\Policies;

use App\Enums\Permission;

class RolePolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManagePermissions];

    protected const CHANGE = [Permission::ManagePermissions];
}
