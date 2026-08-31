<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proctor_monitor_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->unsignedBigInteger('exam_id')->nullable()->index();
            $table->unsignedBigInteger('attempt_id')->nullable()->index();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('super_admin_id')->nullable()->index();
            $table->string('viewer_role', 32)->default('admin'); // admin|superadmin
            $table->timestamp('started_at');
            $table->timestamp('last_heartbeat_at');
            $table->timestamp('ended_at')->nullable()->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['admin_id', 'ended_at']);
            $table->index(['exam_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proctor_monitor_sessions');
    }
};
