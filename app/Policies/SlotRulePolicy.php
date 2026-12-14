<?php

namespace App\Policies;

use App\Models\SlotRule;
use App\Models\User;

class SlotRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function view(User $user, SlotRule $slotRule): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function update(User $user, SlotRule $slotRule): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function delete(User $user, SlotRule $slotRule): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }
}
