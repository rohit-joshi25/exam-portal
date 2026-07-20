<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_exam_answers')) {
            return;
        }

        Schema::create('user_exam_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('attempt_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('exam_id')->index();
            $table->unsignedBigInteger('question_id')->index();
            $table->string('selected_option')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->boolean('admin_checked')->default(false);
            $table->decimal('marks_awarded', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        //
    }
};
