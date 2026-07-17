<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identity-owned auth tables (shared OEMS MySQL).
 * Safe to run against an existing monolith DB: creates only if missing,
 * and adds auth columns if the table already exists without them.
 *
 * OTP is stored in Redis — no admin_otps / super_admin_otps tables.
 *
 * Set RUN_MIGRATIONS=true only when this service should own schema bootstrap.
 * Against a monolith that already migrated these tables, leave RUN_MIGRATIONS=false.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->ensureUsersAuthSchema();
        $this->ensureAdminsTable();
        $this->ensureSuperAdminsTable();
    }

    public function down(): void
    {
        // Do not drop shared OEMS tables from the identity service.
    }

    private function ensureUsersAuthSchema(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('password');
                $table->string('phone_number', 20)->nullable()->index();
                $table->string('role')->default('student')->index();
                $table->string('status')->default('active')->index();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->boolean('must_change_password')->default(false);
                $table->string('name')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number', 20)->nullable()->index();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('student')->index();
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->index();
            }
            if (! Schema::hasColumn('users', 'school_id')) {
                $table->unsignedBigInteger('school_id')->nullable()->index();
            }
            if (! Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false);
            }
            if (! Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    private function ensureAdminsTable(): void
    {
        if (Schema::hasTable('admins')) {
            return;
        }

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('mobile', 20)->nullable()->index();
            $table->string('password');
            $table->string('role')->default('school_admin')->index();
            $table->string('status')->default('active')->index();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    private function ensureSuperAdminsTable(): void
    {
        if (Schema::hasTable('super_admins')) {
            return;
        }

        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('mobile', 20)->nullable()->index();
            $table->string('role')->default('superadmin')->index();
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }
};
