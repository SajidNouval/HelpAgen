<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classification_estimates', function (Blueprint $table) {
            $table->string('classification', 20)->primary();
            $table->decimal('hours', 8, 2);
            $table->timestamps();
        });

        $now = now();
        DB::table('classification_estimates')->insert([
            ['classification' => 'minor', 'hours' => 80, 'created_at' => $now, 'updated_at' => $now],
            ['classification' => 'standar', 'hours' => 160, 'created_at' => $now, 'updated_at' => $now],
            ['classification' => 'besar', 'hours' => 240, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('classification_estimates');
    }
};
