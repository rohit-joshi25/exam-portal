<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Widen staff_requests PII columns so Laravel encrypted casts fit
 * (ciphertext is longer than plaintext). Drops unique(email) if present —
 * uniqueness is enforced in the app after decrypt. No-op when table missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_requests')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        $emailIndexes = DB::select("SHOW INDEX FROM staff_requests WHERE Column_name = 'email'");
        foreach ($emailIndexes as $index) {
            $name = $index->Key_name ?? null;
            if ($name && $name !== 'PRIMARY') {
                DB::statement("ALTER TABLE staff_requests DROP INDEX `{$name}`");
            }
        }

        // VARCHAR (not TEXT) avoids MySQL "key length" issues if an index remains.
        DB::statement('ALTER TABLE staff_requests MODIFY email VARCHAR(1000) NOT NULL');
        DB::statement('ALTER TABLE staff_requests MODIFY mobile VARCHAR(1000) NULL');
        DB::statement('ALTER TABLE staff_requests MODIFY password VARCHAR(1000) NOT NULL');
        DB::statement('ALTER TABLE staff_requests MODIFY aadhaar_number VARCHAR(1000) NULL');
        DB::statement('ALTER TABLE staff_requests MODIFY aadhaar_name VARCHAR(1000) NULL');
    }

    public function down(): void
    {
        // Irreversible widen for shared DB safety.
    }
};
