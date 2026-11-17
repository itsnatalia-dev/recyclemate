<?php

namespace App\Policies;

use App\Enums\DepositMethod;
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

        return $this->managesPartner($user, $deposit)
            && $deposit->status === DepositStatus::Submitted;
    }

    public function startPickup(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->managesPartner($user, $deposit)
            && $deposit->method === DepositMethod::Pickup
            && $deposit->status === DepositStatus::Confirmed;
    }

    public function reject(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->managesPartner($user, $deposit)
            && $deposit->status->isOpen();
    }

    public function verify(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->managesPartner($user, $deposit)
            && in_array($deposit->status, [DepositStatus::Confirmed, DepositStatus::PickingUp], true);
    }

    public function complete(User $user, Deposit $deposit): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->managesPartner($user, $deposit)
            && $deposit->status === DepositStatus::Verified;
    }

    /**
     * Whether the user operates the partner location handling the deposit.
     */
    private function managesPartner(User $user, Deposit $deposit): bool
    {
        return $user->isPartner()
            && $user->partner?->id === $deposit->partner_id;
    }
}
