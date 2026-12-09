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

    public function startWorkIfNeeded(Task $task, ?User $actor, DateTimeInterface $happenedAt): void
    {
        $events = $task->activityLogs()->get(['id', 'type', 'message']);
        $latestAssignment = $events->last(fn (TaskActivityLog $event): bool => in_array($event->type, ['admin_assigned', 'staff_accepted'], true));
        $hasStartInCurrentAssignment = $events->contains(function (TaskActivityLog $event) use ($latestAssignment): bool {
            if ($event->type !== 'work_started'
                || str_starts_with($event->message, 'Tugas langsung mulai dikerjakan setelah')
                || str_starts_with($event->message, 'Tugas mulai dikerjakan otomatis setelah penugasan')) {
                return false;
            }

            return $latestAssignment === null || $event->id > $latestAssignment->id;
        });
        $hasProgressInCurrentAssignment = $events->contains(fn (TaskActivityLog $event): bool => in_array($event->type, ['auto_progress', 'daily_update'], true)
            && ($latestAssignment === null || $event->id > $latestAssignment->id));

        if (! $hasStartInCurrentAssignment && ! $hasProgressInCurrentAssignment) {
            $this->record($task, $actor, 'work_started', 'Pekerjaan mulai dikerjakan sesuai antrean jam kerja staff.', $happenedAt);
            $task->unsetRelation('activityLogs');
        }
    }
}
