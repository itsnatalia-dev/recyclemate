<?php

namespace App\Policies;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Models\User;

class DepositPolicy
{
    /**
     * Determine whether the user can view any deposits.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($deposit->user_id === $user->id) {
            return true;
        }

        return $user->isPartner()
            && $user->partner?->id === $deposit->partner_id;
    }

    public function create(User $user): bool
    {
        return $user->isUser();
    }

    public function cancel(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $deposit->user_id === $user->id
            && $deposit->canBeCancelledByUser();
    }

    public function confirm(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPartner()
            && $user->partner?->id === $deposit->partner_id
            && $deposit->status === DepositStatus::Submitted;
    }

    public function verify(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPartner()
            && $user->partner?->id === $deposit->partner_id
            && in_array($deposit->status, [DepositStatus::Confirmed, DepositStatus::PickingUp], true);
    }
}
