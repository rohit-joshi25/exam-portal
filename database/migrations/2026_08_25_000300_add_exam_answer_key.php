<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'defer_answer_key')) {
                $table->boolean('defer_answer_key')->default(false)->after('paper_sections');
            }
            if (! Schema::hasColumn('exams', 'answer_key')) {
                $table->json('answer_key')->nullable()->after('defer_answer_key');
            }
            if (! Schema::hasColumn('exams', 'answer_key_uploaded_at')) {
                $table->timestamp('answer_key_uploaded_at')->nullable()->after('answer_key');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'answer_key_uploaded_at')) {
                $table->dropColumn('answer_key_uploaded_at');
            }
            if (Schema::hasColumn('exams', 'answer_key')) {
                $table->dropColumn('answer_key');
            }
            if (Schema::hasColumn('exams', 'defer_answer_key')) {
                $table->dropColumn('defer_answer_key');
            }
        });
    }
};
