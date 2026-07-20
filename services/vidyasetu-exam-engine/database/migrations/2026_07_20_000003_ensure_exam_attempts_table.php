<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_attempts')) {
            return;
        }

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('exam_id')->index();
            $table->unsignedBigInteger('monitor_block_id')->nullable();
            $table->integer('total_questions')->default(0);
            $table->integer('total_correct')->default(0);
            $table->decimal('score', 8, 2)->default(0);
            $table->string('session_token', 64)->nullable()->index();
            $table->enum('status', [
                'in_progress', 'submitted', 'evaluated', 'approved', 'rejected', 'expired', 'terminated',
            ])->default('in_progress')->index();
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->integer('extra_time_seconds')->default(0);
            $table->string('terminated_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('question_order')->nullable();
            $table->string('assigned_set_code', 4)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'exam_id']);
        });
    }

    public function down(): void
    {
        //
    }
};
