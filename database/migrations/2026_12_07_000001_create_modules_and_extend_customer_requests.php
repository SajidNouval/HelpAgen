<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('module_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->string('requester_name')->nullable();
            $table->string('requester_email')->nullable();
            $table->string('requester_phone', 30)->nullable();
            $table->string('requester_unit')->nullable();
            $table->string('request_kind', 20)->default('regular');
            $table->date('desired_completion_date')->nullable();
            $table->text('background')->nullable();
            $table->text('current_condition')->nullable();
            $table->text('expected_change')->nullable();
            $table->text('unit_benefit')->nullable();
            $table->text('target_impact')->nullable();
            $table->text('urgent_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('module_id');
            $table->dropColumn([
                'requester_name', 'requester_email', 'requester_phone', 'requester_unit',
                'request_kind', 'desired_completion_date', 'background', 'current_condition',
                'expected_change', 'unit_benefit', 'target_impact', 'urgent_reason',
            ]);
        });
        Schema::dropIfExists('modules');
    }
};
