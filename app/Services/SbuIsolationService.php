<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SbuIsolationService
{
    /**
     * Scopes any Project query to the authenticated user's exact organisational boundary.
     */
    public function scopeProjects(Builder $query, User $user): Builder
    {
        if ($user->hasRole('super_admin')) {
            return $query;
        }
        if ($user->hasRole('sbu_admin')) {
            return $user->sbu_id === null
                ? $query->whereRaw('1 = 0')
                : $query->where('sbu_id', $user->sbu_id);
        }
        if ($user->hasRole('hod')) {
            return ($user->sbu_id === null || $user->department_id === null)
                ? $query->whereRaw('1 = 0')
                : $query->where('sbu_id', $user->sbu_id)->where('department_id', $user->department_id);
        }
        if ($user->hasRole('project_manager')) {
            return $query->where('project_manager_id', $user->id);
        }

        // Employee: STRICT — only projects where they actually have an assigned task
        return $query->whereHas('tasks', fn (Builder $q) => $q->where('assigned_to', $user->id));
    }

    /**
     * Scopes any Task query strictly (Employees see ONLY own assigned tasks).
     */
    public function scopeTasks(Builder $query, User $user): Builder
    {
        if ($user->hasRole('super_admin')) {
            return $query;
        }
        if ($user->hasRole('sbu_admin')) {
            return $user->sbu_id === null
                ? $query->whereRaw('1 = 0')
                : $query->whereHas('project', fn (Builder $q) => $q->where('sbu_id', $user->sbu_id));
        }
        if ($user->hasRole('hod')) {
            return ($user->sbu_id === null || $user->department_id === null)
                ? $query->whereRaw('1 = 0')
                : $query->whereHas('project', fn (Builder $q) => $q
                    ->where('sbu_id', $user->sbu_id)
                    ->where('department_id', $user->department_id));
        }
        if ($user->hasRole('project_manager')) {
            return $query->whereHas('project', fn (Builder $q) => $q->where('project_manager_id', $user->id));
        }

        return $query->where('assigned_to', $user->id);
    }

    /**
     * Ensures a candidate user belongs to the same SBU before project/task assignment.
     */
    public function assertSameSbu(int $sbuId, User $target): bool
    {
        return $target->is_active && $target->sbu_id !== null && $target->sbu_id === $sbuId;
    }
}
