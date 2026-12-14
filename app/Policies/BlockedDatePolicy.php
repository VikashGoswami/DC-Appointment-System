<?php

namespace App\Policies;

use App\Models\BlockedDate;
use App\Models\User;

class BlockedDatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function view(User $user, BlockedDate $blockedDate): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function update(User $user, BlockedDate $blockedDate): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function delete(User $user, BlockedDate $blockedDate): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }
}
