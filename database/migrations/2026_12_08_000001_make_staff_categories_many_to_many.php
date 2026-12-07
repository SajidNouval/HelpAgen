<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['category_id', 'user_id']);
            $table->index(['user_id', 'category_id']);
        });

        DB::table('users')->where('role', 'staff')->whereNotNull('category_id')->orderBy('id')->get(['id', 'category_id'])->each(function ($user): void {
            DB::table('category_user')->insert([
                'category_id' => $user->category_id,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_user');
    }
};
