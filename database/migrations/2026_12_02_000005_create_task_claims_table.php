<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('requested_at', 6);
            $table->unique(['task_id', 'staff_id']);
            $table->index(['task_id', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_claims');
    }
};
