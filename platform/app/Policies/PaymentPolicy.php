<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

/** Financial staff see and decide. Students see only their own. Nobody deletes a payment. */
class PaymentPolicy
{
    private const VIEW = [Permission::ManagePayments, Permission::ViewFinancialReports];

    public function viewAny(User $user): bool
    {
        return $user->canAny(self::VIEW);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->canAny(self::VIEW) || $user->student?->getKey() === $payment->student_id;
    }

    /** Payments are sent by students from the learning portal, never added by staff. */
    public function create(User $user): bool
    {
        return false;
    }

    /** Approving, rejecting and taking back. */
    public function update(User $user, Payment $payment): bool
    {
        return $user->can(Permission::ManagePayments);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
