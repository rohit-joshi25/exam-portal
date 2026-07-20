<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Performance indexes for exam hot path — no-op when already present. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_attempts')) {
            if (! $this->indexExists('exam_attempts', 'exam_attempts_status_school_id_index')) {
                Schema::table('exam_attempts', function (Blueprint $table) {
                    $table->index(['status', 'school_id'], 'exam_attempts_status_school_id_index');
                });
            }

            if (! $this->indexExists('exam_attempts', 'exam_attempts_exam_id_status_index')) {
                Schema::table('exam_attempts', function (Blueprint $table) {
                    $table->index(['exam_id', 'status'], 'exam_attempts_exam_id_status_index');
                });
            }
        }

        if (Schema::hasTable('user_exam_answers')
            && ! $this->indexExists('user_exam_answers', 'user_exam_answers_exam_id_user_id_index')) {
            Schema::table('user_exam_answers', function (Blueprint $table) {
                $table->index(['exam_id', 'user_id'], 'user_exam_answers_exam_id_user_id_index');
            });
        }
    }

    public function down(): void
    {
        //
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $rows = $connection->select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $index]
        );

        return $rows !== [];
    }
};
