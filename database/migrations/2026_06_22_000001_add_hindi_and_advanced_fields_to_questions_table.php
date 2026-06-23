<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('language', 12)->default('en')->after('type');
            $table->string('topic')->nullable()->after('subject');
            $table->text('question_text_hi')->nullable()->after('question_text');
            $table->string('option_a_hi')->nullable()->after('option_a');
            $table->string('option_b_hi')->nullable()->after('option_b');
            $table->string('option_c_hi')->nullable()->after('option_c');
            $table->string('option_d_hi')->nullable()->after('option_d');
            $table->text('explanation')->nullable()->after('correct_option');
            $table->text('explanation_hi')->nullable()->after('explanation');
        });

        DB::statement("ALTER TABLE questions MODIFY type VARCHAR(20) NOT NULL DEFAULT 'mcq'");
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn([
                'language',
                'topic',
                'question_text_hi',
                'option_a_hi',
                'option_b_hi',
                'option_c_hi',
                'option_d_hi',
                'explanation',
                'explanation_hi',
            ]);
        });

        DB::statement("ALTER TABLE questions MODIFY type ENUM('mcq') NOT NULL DEFAULT 'mcq'");
    }
};
