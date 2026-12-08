<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['new_program', 'modification']);
            $table->enum('classification', ['minor', 'standar', 'besar']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('estimated_hours', 8, 2);
            $table->decimal('remaining_hours', 8, 2);
            $table->date('start_date')->nullable();
            $table->date('estimated_end_date')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'in_review', 'completed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
