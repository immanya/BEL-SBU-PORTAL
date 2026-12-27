<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        $project = $task->project;
        if (! $project) {
            return false; // Fail-closed if parent project is missing or soft-deleted
        }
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

        // Employee: STRICT — own assigned tasks only; never colleagues' private tasks
        return $task->assigned_to === $user->id;
    }

    public function updateProgress(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * Server-recorded task timer (`task_time_logs`):
     * Only the assigned user may start/stop a timer on their own task.
     */
    public function trackTime(User $user, Task $task): bool
    {
        return $task->project !== null
            && $task->assigned_to !== null
            && $task->assigned_to === $user->id;
    }

    public function reassign(User $user, Task $task): bool
    {
        // Employees explicitly CANNOT reassign tasks
        return ! $user->hasRole('employee') && $this->view($user, $task);
    }

    public function changeDueDate(User $user, Task $task): bool
    {
        // Employees explicitly CANNOT change task due dates
        return ! $user->hasRole('employee') && $this->view($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        // Employees explicitly CANNOT delete tasks
        return ! $user->hasRole('employee') && $this->view($user, $task);
    }
}
