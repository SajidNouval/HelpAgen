<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_activity_logs', function (Blueprint $table): void {
            $table->string('priority', 10)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('task_activity_logs', function (Blueprint $table): void {
            $table->dropIndex(['priority']);
            $table->dropColumn('priority');
        });
    }
};
