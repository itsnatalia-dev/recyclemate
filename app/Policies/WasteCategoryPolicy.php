<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WasteCategory;

class WasteCategoryPolicy
{
    /**
     * Determine whether the user can view any waste categories.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WasteCategory $wasteCategory): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, WasteCategory $wasteCategory): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, WasteCategory $wasteCategory): bool
    {
        return $user->isAdmin();
    }
}
