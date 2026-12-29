<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\PortalEventNotification;
use Illuminate\Console\Command;

class NotifyDueTasksCommand extends Command
{
    protected $signature = 'bel:notify-due-tasks';

    protected $description = 'Send offline database notifications for tasks due within two days (idempotent daily).';

    public function handle(): int
    {
        $today = now()->toDateString();
        $deadline = now()->addDays(2)->toDateString();

        $tasks = Task::with('assignee')
            ->where('status', '!=', 'completed')
            ->whereNotNull('assigned_to')
            ->whereBetween('due_date', [$today, $deadline])
            ->get();

        $sent = 0;
        foreach ($tasks as $task) {
            $user = $task->assignee;
            if (! $user || ! $user->is_active) {
                continue;
            }

            // Prevent duplicate alert for the same task on the same day
            $alreadySent = $user->notifications()
                ->whereDate('created_at', $today)
                ->where('data->event_type', 'task_due_soon')
                ->where('data->meta->task_id', $task->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $user->notify(new PortalEventNotification(
                'task_due_soon',
                'Task due within 2 days',
                "\"{$task->title}\" is due on {$task->due_date->format('Y-m-d')}.",
                route('tasks.show', $task),
                ['task_id' => $task->id]
            ));
            $sent++;
        }

        $this->info("Sent {$sent} due-soon notification(s).");

        return self::SUCCESS;
    }
}
