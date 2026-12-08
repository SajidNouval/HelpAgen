<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve existing Major tasks as the new Besar classification.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tasks MODIFY classification ENUM('minor', 'major', 'standar', 'besar') NOT NULL");
        }

        DB::table('tasks')->where('classification', 'major')->update(['classification' => 'besar']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tasks MODIFY classification ENUM('minor', 'standar', 'besar') NOT NULL");
        }
    }

    public function down(): void
    {
        DB::table('tasks')->where('classification', 'standar')->update(['classification' => 'major']);
        DB::table('tasks')->where('classification', 'besar')->update(['classification' => 'major']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tasks MODIFY classification ENUM('minor', 'major') NOT NULL");
        }
    }
};
