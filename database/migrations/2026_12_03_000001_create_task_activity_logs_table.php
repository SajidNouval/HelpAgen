<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->text('message');
            $table->timestamp('happened_at', 6);
            $table->timestamps();
            $table->index(['task_id', 'happened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_activity_logs');
    }
};
