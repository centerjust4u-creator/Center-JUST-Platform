<?php

namespace App\Policies;

use App\Enums\Permission;

class UserPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageUsers];

    protected const CHANGE = [Permission::ManageUsers];
}
