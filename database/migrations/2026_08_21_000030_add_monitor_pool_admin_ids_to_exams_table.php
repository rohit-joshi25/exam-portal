<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'monitor_pool_admin_ids')) {
                $table->json('monitor_pool_admin_ids')->nullable()->after('slot_access_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (Schema::hasColumn('exams', 'monitor_pool_admin_ids')) {
                $table->dropColumn('monitor_pool_admin_ids');
            }
        });
    }
};
