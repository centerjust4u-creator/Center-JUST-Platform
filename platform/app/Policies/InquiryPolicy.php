<?php

namespace App\Policies;

use App\Enums\Permission;

class InquiryPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ManageSupport];

    protected const CHANGE = [Permission::ManageSupport];
}
