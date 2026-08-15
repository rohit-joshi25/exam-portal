<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Requires duplicate (school_id, admission_number) rows to be cleaned first.
        Schema::table('users', function (Blueprint $table) {
            $table->unique(['school_id', 'admission_number'], 'users_school_admission_unique');
        });

        if (Schema::hasTable('student_profiles')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->unique(['school_id', 'admission_number'], 'student_profiles_school_admission_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_school_admission_unique');
        });

        if (Schema::hasTable('student_profiles')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->dropUnique('student_profiles_school_admission_unique');
            });
        }
    }
};
