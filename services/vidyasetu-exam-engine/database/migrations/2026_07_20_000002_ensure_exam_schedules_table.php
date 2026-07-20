<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_schedules')) {
            return;
        }

        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_id')->index();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->boolean('late_entry_allowed')->default(false);
            $table->integer('late_entry_minutes')->default(0);
            $table->integer('max_attempts')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        //
    }
};
