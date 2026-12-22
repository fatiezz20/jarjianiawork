<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function update(User $user, User $managedUser): bool
    {
        return $this->canManageUsers($user);
    }

    public function delete(User $user, User $managedUser): bool
    {
        return $this->canManageUsers($user);
    }

    private function canManageUsers(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }
}
