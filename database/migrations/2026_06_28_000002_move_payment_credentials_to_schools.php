<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('active_payment_gateway', 20)->nullable()->after('status');
        });

        Schema::table('admin_payment_gateway_credentials', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained('schools')->cascadeOnDelete();
        });

        if (Schema::hasColumn('admin_payment_gateway_credentials', 'admin_id')) {
            $rows = DB::table('admin_payment_gateway_credentials')->get();
            foreach ($rows as $row) {
                $schoolId = DB::table('admins')->where('id', $row->admin_id)->value('school_id');
                if ($schoolId) {
                    DB::table('admin_payment_gateway_credentials')
                        ->where('id', $row->id)
                        ->update(['school_id' => $schoolId]);
                }
            }

            $adminGateways = DB::table('admins')
                ->whereNotNull('active_payment_gateway')
                ->get(['school_id', 'active_payment_gateway']);

            foreach ($adminGateways as $admin) {
                if ($admin->school_id) {
                    DB::table('schools')
                        ->where('id', $admin->school_id)
                        ->whereNull('active_payment_gateway')
                        ->update(['active_payment_gateway' => $admin->active_payment_gateway]);
                }
            }

            Schema::table('admin_payment_gateway_credentials', function (Blueprint $table) {
                $table->dropForeign(['admin_id']);
                $table->dropUnique(['admin_id', 'gateway']);
                $table->dropColumn('admin_id');
            });
        }

        Schema::table('admin_payment_gateway_credentials', function (Blueprint $table) {
            $table->unique(['school_id', 'gateway']);
        });

        if (Schema::hasColumn('admins', 'active_payment_gateway')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('active_payment_gateway');
            });
        }
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('active_payment_gateway', 20)->nullable()->after('status');
        });

        Schema::table('admin_payment_gateway_credentials', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'gateway']);
            $table->foreignId('admin_id')->nullable()->after('id')->constrained('admins')->cascadeOnDelete();
            $table->dropForeign(['school_id']);
            $table->dropColumn('school_id');
            $table->unique(['admin_id', 'gateway']);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('active_payment_gateway');
        });
    }
};
