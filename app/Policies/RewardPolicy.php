<?php

namespace App\Policies;

use App\Models\Reward;
use App\Models\User;

class RewardPolicy
{
    /**
     * Determine whether the user can browse the reward catalog.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Reward $reward): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Reward $reward): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Reward $reward): bool
    {
        return $user->isAdmin();
    }
}
