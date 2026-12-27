<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskTimerService
{
    public function __construct(private readonly AuthSecurityService $security) {}

    /**
     * Starts a server-recorded timer on a task.
     * Enforces single running timer per user (auto-stops any previous active timer).
     */
    public function start(Task $task, User $user, Request $request): TaskTimeLog
    {
        return DB::transaction(function () use ($task, $user, $request) {
            if (! config('bel.task_timer.allow_multiple_running_per_user', false)) {
                $runningLogs = TaskTimeLog::where('user_id', $user->id)
                    ->whereNull('stopped_at')
                    ->lockForUpdate()
                    ->get();

                foreach ($runningLogs as $running) {
                    $this->finalizeLog($running, $user, 'Auto-stopped when starting another task timer.', $request);
                }
            }

            $log = TaskTimeLog::create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'started_at' => now(),
            ]);

            $this->security->log(
                $user->id,
                $task->project?->sbu_id,
                'task_timer_started',
                TaskTimeLog::class,
                $log->id,
                "Started server timer on task #{$task->id}.",
                [],
                ['task_id' => $task->id, 'started_at' => $log->started_at->toIso8601String()],
                $request
            );

            return $log;
        });
    }

    /**
     * Stops an active timer and computes duration strictly on the server.
     */
    public function stop(TaskTimeLog $log, User $user, ?string $note, Request $request): TaskTimeLog
    {
        abort_if($log->user_id !== $user->id, 403, 'You can only stop your own task timer.');
        abort_if(! $log->isRunning(), 422, 'This timer is already stopped.');

        return DB::transaction(fn () => $this->finalizeLog($log, $user, $note, $request));
    }

    private function finalizeLog(TaskTimeLog $log, User $user, ?string $note, Request $request): TaskTimeLog
    {
        $maxSeconds = max(1, (int) config('bel.task_timer.max_single_session_hours', 12)) * 3600;
        $stoppedAt = now();
        $elapsed = max(0, (int) $log->started_at->diffInSeconds($stoppedAt));
        $duration = min($elapsed, $maxSeconds);

        $log->forceFill([
            'stopped_at' => $stoppedAt,
            'duration_seconds' => $duration,
            'note' => $note ? mb_substr(trim($note), 0, 500) : $log->note,
        ])->save();

        $this->security->log(
            $user->id,
            $log->task?->project?->sbu_id,
            'task_timer_stopped',
            TaskTimeLog::class,
            $log->id,
            "Stopped server timer on task #{$log->task_id} ({$duration}s recorded).",
            [],
            ['task_id' => $log->task_id, 'duration_seconds' => $duration, 'capped' => $elapsed > $maxSeconds],
            $request
        );

        return $log;
    }
}
