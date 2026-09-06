<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'slot_access_mode')) {
                $table->string('slot_access_mode', 20)->default('admin_only')->after('slot_auto_capacity');
            }
        });

        if (! Schema::hasTable('exam_slot_students')) {
            Schema::create('exam_slot_students', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
                $table->foreignId('exam_slot_id')->constrained('exam_slots')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->foreignId('assigned_by')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamps();

                $table->unique(['exam_id', 'user_id']);
                $table->index(['exam_slot_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_slot_students');

        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'slot_access_mode')) {
                $table->dropColumn('slot_access_mode');
            }
        });
    }
};
