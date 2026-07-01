<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('use_question_sets')->default(false)->after('shuffle_options');
            $table->unsignedTinyInteger('question_set_count')->default(1)->after('use_question_sets');
            $table->boolean('shuffle_set_assignment')->default(false)->after('question_set_count');
            $table->boolean('shuffle_within_sets')->default(false)->after('shuffle_set_assignment');
            $table->json('question_sets')->nullable()->after('selected_questions');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->string('assigned_set_code', 4)->nullable()->after('question_order');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('assigned_set_code');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'use_question_sets',
                'question_set_count',
                'shuffle_set_assignment',
                'shuffle_within_sets',
                'question_sets',
            ]);
        });
    }
};
