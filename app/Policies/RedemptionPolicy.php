<?php

namespace App\Policies;

use App\Models\Redemption;
use App\Models\User;

class RedemptionPolicy
{
    /**
     * Determine whether the user can browse every redemption.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Redemption $redemption): bool
    {
        return $user->isAdmin() || $redemption->user_id === $user->id;
    }

    /**
     * Residents may cancel their own redemption while it is still pending.
     */
    public function cancel(User $user, Redemption $redemption): bool
    {
        return $redemption->user_id === $user->id && $redemption->status->isPending();
    }

    /**
     * Admins process pending redemptions.
     */
    public function update(User $user, Redemption $redemption): bool
    {
        return $user->isAdmin();
    }
}
