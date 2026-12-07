<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->string('priority', 10)->default('low')->index();
        });

        DB::table('task_activity_logs')
            ->where('type', 'daily_update')
            ->whereNotNull('priority')
            ->orderBy('happened_at')
            ->orderBy('id')
            ->get(['task_id', 'priority'])
            ->each(fn ($activity) => DB::table('tasks')->where('id', $activity->task_id)->update(['priority' => $activity->priority]));

        Schema::table('task_activity_logs', function (Blueprint $table): void {
            $table->dropIndex(['priority']);
            $table->dropColumn('priority');
        });
    }

    public function down(): void
    {
        Schema::table('task_activity_logs', function (Blueprint $table): void {
            $table->string('priority', 10)->nullable()->index();
        });

        DB::table('tasks')->whereNotNull('priority')->orderBy('id')->get(['id', 'priority'])->each(function ($task): void {
            $activityId = DB::table('task_activity_logs')
                ->where('task_id', $task->id)
                ->where('type', 'daily_update')
                ->orderByDesc('happened_at')
                ->orderByDesc('id')
                ->value('id');

            if ($activityId !== null) {
                DB::table('task_activity_logs')->where('id', $activityId)->update(['priority' => $task->priority]);
            }
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['priority']);
            $table->dropColumn('priority');
        });
    }
};
