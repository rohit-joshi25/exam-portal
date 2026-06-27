<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_violations', function (Blueprint $table) {
            $table->string('face_snapshot_path')->nullable()->after('ip_address');
            $table->string('screen_snapshot_path')->nullable()->after('face_snapshot_path');
            $table->timestamp('snapshots_expire_at')->nullable()->after('screen_snapshot_path');
        });
    }

    public function down(): void
    {
        Schema::table('exam_violations', function (Blueprint $table) {
            $table->dropColumn(['face_snapshot_path', 'screen_snapshot_path', 'snapshots_expire_at']);
        });
    }
};
