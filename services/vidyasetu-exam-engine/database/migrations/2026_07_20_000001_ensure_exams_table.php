<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Exam-engine owned table. Safe on shared DBs: no-op when table already exists. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams')) {
            return;
        }

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->json('rules')->nullable();
            $table->json('notification_settings')->nullable();
            $table->string('title');
            $table->string('class');
            $table->string('subject');
            $table->integer('total_marks')->default(0);
            $table->integer('duration_minutes');
            $table->text('instructions')->nullable();
            $table->enum('status', ['draft', 'published', 'closed'])->default('draft');
            $table->json('selected_questions')->nullable();
            $table->json('question_sets')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('academic_session');
            $table->string('exam_type');
            $table->string('exam_mode', 20)->default('school');
            $table->uuid('registration_token')->nullable();
            $table->boolean('registration_enabled')->default(false);
            $table->decimal('registration_fee', 10, 2)->default(0);
            $table->timestamp('registration_opens_at')->nullable();
            $table->timestamp('registration_closes_at')->nullable();
            $table->integer('pass_marks')->nullable();
            $table->boolean('negative_marking')->default(false);
            $table->decimal('negative_marks', 5, 2)->default(0);
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('use_question_sets')->default(false);
            $table->unsignedTinyInteger('question_set_count')->default(1);
            $table->boolean('shuffle_set_assignment')->default(false);
            $table->boolean('shuffle_within_sets')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Do not drop shared production tables.
    }
};
