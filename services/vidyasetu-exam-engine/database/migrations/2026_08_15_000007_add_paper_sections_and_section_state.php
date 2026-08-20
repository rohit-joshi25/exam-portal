<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Safe on shared DBs: add columns only when missing. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'paper_sections')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->json('paper_sections')->nullable();
            });
        }

        if (Schema::hasTable('exam_attempts') && ! Schema::hasColumn('exam_attempts', 'section_state')) {
            Schema::table('exam_attempts', function (Blueprint $table) {
                $table->json('section_state')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Do not drop shared production columns.
    }
};
