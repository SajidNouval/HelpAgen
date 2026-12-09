<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_logs', function (Blueprint $table): void {
            $table->dropForeign(['staff_id']);
            $table->foreignId('staff_id')->nullable()->change();
            $table->foreign('staff_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('work_logs')->whereNull('staff_id')->exists()) {
            throw new RuntimeException('Cannot restore the required staff reference while anonymous historical work logs exist.');
        }

        Schema::table('work_logs', function (Blueprint $table): void {
            $table->dropForeign(['staff_id']);
            $table->foreignId('staff_id')->nullable(false)->change();
            $table->foreign('staff_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
