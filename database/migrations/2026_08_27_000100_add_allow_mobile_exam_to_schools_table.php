<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirror of school-service migration for shared DB / local BFF.
 * Super Admin unlocks mobile/tablet live exams per school (default off).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        if (! Schema::hasColumn('schools', 'allow_mobile_exam')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->boolean('allow_mobile_exam')->default(false)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'allow_mobile_exam')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('allow_mobile_exam');
            });
        }
    }
};
