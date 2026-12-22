<?php

namespace App\Policies;

use App\Enums\Permission;

class AuditLogPolicy extends AdministrationPolicy
{
    protected const VIEW = [Permission::ViewAuditLog];

    protected const CHANGE = [];
}
