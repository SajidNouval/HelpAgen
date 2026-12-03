<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use DateTimeInterface;

class TaskActivityLogger
{
    public function record(
        Task $task,
        ?User $actor,
        string $type,
        string $message,
        ?DateTimeInterface $happenedAt = null,
    ): TaskActivityLog {
        return $task->activityLogs()->create([
            'actor_id' => $actor?->id,
            'type' => $type,
            'message' => $message,
            'happened_at' => $happenedAt ?? now(config('app.timezone')),
        ]);
    }
}
