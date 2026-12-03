<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now(config('app.timezone'));
            $tasks = DB::table('tasks')
                ->whereNotNull('staff_id')
                ->where('status', 'pending')
                ->get(['id', 'staff_id']);

            foreach ($tasks as $task) {
                DB::table('tasks')
                    ->where('id', $task->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'in_progress',
                        'updated_at' => $now,
                    ]);

                $alreadyStarted = DB::table('task_activity_logs')
                    ->where('task_id', $task->id)
                    ->where('type', 'work_started')
                    ->exists();

                if (! $alreadyStarted) {
                    DB::table('task_activity_logs')->insert([
                        'task_id' => $task->id,
                        'actor_id' => $task->staff_id,
                        'type' => 'work_started',
                        'message' => 'Tugas mulai dikerjakan otomatis setelah penugasan.',
                        'happened_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Do not revert task status: tasks may have progressed after this migration.
    }
};
