<?php

namespace App\Policies;

use App\Enums\WasteItemStatus;
use App\Models\User;
use App\Models\WasteItem;

class WasteItemPolicy
{
    /**
     * Determine whether the user can view any waste items.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WasteItem $wasteItem): bool
    {
        return $user->isAdmin() || $wasteItem->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isUser();
    }

    public function update(User $user, WasteItem $wasteItem): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $wasteItem->user_id === $user->id
            && $wasteItem->status === WasteItemStatus::Draft;
    }

    public function delete(User $user, WasteItem $wasteItem): bool
    {
        return $this->update($user, $wasteItem);
    }
}
