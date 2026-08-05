<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('acted_by')->nullable()->after('rejection_reason');
            $table->timestamp('acted_at')->nullable()->after('acted_by');
        });
    }

    public function down(): void
    {
        Schema::table('admin_requests', function (Blueprint $table) {
            $table->dropColumn(['acted_by', 'acted_at']);
        });
    }
};
