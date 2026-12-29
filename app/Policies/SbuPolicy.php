<?php

namespace App\Policies;

use App\Models\Sbu;
use App\Models\User;

class SbuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin', 'sbu_admin');
    }

    public function view(User $user, Sbu $sbu): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->sbu_id !== null && $user->sbu_id === $sbu->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function rename(User $user, Sbu $sbu): bool
    {
        return $user->hasRole('super_admin') && $sbu->is_name_editable;
    }
}
