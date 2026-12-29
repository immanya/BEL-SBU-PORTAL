<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }
        if ($user->hasRole('sbu_admin')) {
            return $user->sbu_id !== null && $user->sbu_id === $project->sbu_id;
        }
        if ($user->hasRole('hod')) {
            return $user->sbu_id !== null
                && $user->department_id !== null
                && $user->sbu_id === $project->sbu_id
                && $user->department_id === $project->department_id;
        }
        if ($user->hasRole('project_manager')) {
            return $project->project_manager_id === $user->id;
        }

        // Employee: STRICT — only projects where they have an assigned task
        return $project->tasks()->where('assigned_to', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin', 'sbu_admin', 'hod');
    }

    public function update(User $user, Project $project): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }
        if ($user->hasRole('sbu_admin')) {
            return $user->sbu_id !== null && $user->sbu_id === $project->sbu_id;
        }
        if ($user->hasRole('hod')) {
            return $user->sbu_id !== null
                && $user->department_id !== null
                && $user->sbu_id === $project->sbu_id
                && $user->department_id === $project->department_id;
        }

        return $user->hasRole('project_manager') && $project->project_manager_id === $user->id;
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('sbu_admin')
            && $user->sbu_id !== null
            && $user->sbu_id === $project->sbu_id;
    }
}
