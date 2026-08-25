<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'question_image')) {
                $table->string('question_image', 512)->nullable()->after('question_text_hi');
            }
            if (! Schema::hasColumn('questions', 'option_a_image')) {
                $table->string('option_a_image', 512)->nullable()->after('option_a_hi');
            }
            if (! Schema::hasColumn('questions', 'option_b_image')) {
                $table->string('option_b_image', 512)->nullable()->after('option_b_hi');
            }
            if (! Schema::hasColumn('questions', 'option_c_image')) {
                $table->string('option_c_image', 512)->nullable()->after('option_c_hi');
            }
            if (! Schema::hasColumn('questions', 'option_d_image')) {
                $table->string('option_d_image', 512)->nullable()->after('option_d_hi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            foreach (['question_image', 'option_a_image', 'option_b_image', 'option_c_image', 'option_d_image'] as $col) {
                if (Schema::hasColumn('questions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
