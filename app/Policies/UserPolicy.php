<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin', 'sbu_admin', 'hod');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin', 'sbu_admin');
    }

    public function update(User $user, User $target): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // SBU Admin: own SBU ONLY, never manage Super Admins or other SBUs' admins
        return $user->hasRole('sbu_admin')
            && $user->sbu_id !== null
            && $target->sbu_id === $user->sbu_id
            && ! $target->hasRole('super_admin');
    }

    public function toggleActive(User $user, User $target): bool
    {
        // Prevent self-lockout / self-deactivation
        if ($user->id === $target->id) {
            return false;
        }

        return $this->update($user, $target);
    }
}
