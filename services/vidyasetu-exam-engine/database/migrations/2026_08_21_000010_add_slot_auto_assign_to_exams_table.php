<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'slot_auto_assign_mode')) {
                $table->string('slot_auto_assign_mode', 20)->default('off')->after('registration_closes_at');
            }
            if (! Schema::hasColumn('exams', 'slot_auto_capacity')) {
                $table->unsignedInteger('slot_auto_capacity')->nullable()->after('slot_auto_assign_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'slot_auto_capacity')) {
                $table->dropColumn('slot_auto_capacity');
            }
            if (Schema::hasColumn('exams', 'slot_auto_assign_mode')) {
                $table->dropColumn('slot_auto_assign_mode');
            }
        });
    }
};
