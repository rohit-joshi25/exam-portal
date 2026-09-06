<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * elearnings.class_id stores student grade labels (e.g. "Class 11"), not numeric FKs.
     * Original migration used unsignedBigInteger, which breaks admin create/update (SQL 1366).
     */
    public function up(): void
    {
        if (! Schema::hasTable('elearnings') || ! Schema::hasColumn('elearnings', 'class_id')) {
            return;
        }

        DB::statement('ALTER TABLE elearnings MODIFY class_id VARCHAR(50) NOT NULL');

        // Legacy rows used bare numbers (12) while student grade is "Class 12".
        DB::statement("
            UPDATE elearnings
            SET class_id = CONCAT('Class ', class_id)
            WHERE class_id REGEXP '^[0-9]+$'
        ");
    }

    public function down(): void
    {
        if (! Schema::hasTable('elearnings') || ! Schema::hasColumn('elearnings', 'class_id')) {
            return;
        }

        // Best-effort reverse: "Class 12" -> 12 (only when suffix is numeric).
        DB::statement("
            UPDATE elearnings
            SET class_id = TRIM(LEADING 'Class ' FROM class_id)
            WHERE class_id LIKE 'Class %'
              AND TRIM(LEADING 'Class ' FROM class_id) REGEXP '^[0-9]+$'
        ");

        DB::statement('ALTER TABLE elearnings MODIFY class_id BIGINT UNSIGNED NOT NULL');
    }
};
