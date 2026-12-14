<?php

namespace App\Policies;

use App\Models\Purpose;
use App\Models\User;

class PurposePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function view(User $user, Purpose $purpose): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function update(User $user, Purpose $purpose): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function delete(User $user, Purpose $purpose): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }
}
