<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * School-service owned table. Safe on shared DBs: no-op when table already exists.
 * Columns exam_rules / active_payment_gateway / notification_settings may exist
 * for monolith compatibility but are not owned or written by this service.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools')) {
            return;
        }

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('code')->unique();
            $table->string('type')->nullable();
            $table->string('board')->nullable();
            $table->string('registration_no')->nullable();
            $table->integer('established_year')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode')->nullable();
            $table->string('country')->default('India');
            $table->string('contact_number')->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->enum('status', ['active', 'inactive', 'draft'])->default('draft');
            // Legacy / foreign-owned columns kept for shared-schema reads only.
            $table->string('active_payment_gateway', 20)->nullable();
            $table->json('exam_rules')->nullable();
            $table->json('notification_settings')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Do not drop shared production tables from this service.
    }
};
