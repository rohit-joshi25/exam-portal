<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_requests', function (Blueprint $table) {
            // Allow target_user_id to point at admins.id OR users.id depending on target_type.
            $table->dropForeign(['target_user_id']);
        });

        Schema::table('admin_requests', function (Blueprint $table) {
            $table->string('target_type', 20)->default('admin')->after('requester_id');
            $table->index(['target_type', 'target_user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('admin_requests', function (Blueprint $table) {
            $table->dropIndex(['target_type', 'target_user_id']);
            $table->dropColumn('target_type');
        });

        Schema::table('admin_requests', function (Blueprint $table) {
            $table->foreign('target_user_id')->references('id')->on('admins')->onDelete('cascade');
        });
    }
};
