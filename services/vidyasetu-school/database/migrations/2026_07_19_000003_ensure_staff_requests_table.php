<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * School-service owned table. PII columns are encrypted at the application layer
 * (Laravel encrypted casts) — store as text wide enough for ciphertext.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_requests')) {
            return;
        }

        Schema::create('staff_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('requester_id');
            $table->string('name');
            $table->text('email');
            $table->text('mobile')->nullable();
            $table->string('photo')->nullable();
            $table->text('aadhaar_number')->nullable();
            $table->text('aadhaar_name')->nullable();
            $table->date('aadhaar_dob')->nullable();
            $table->enum('aadhaar_gender', ['male', 'female', 'other'])->nullable();
            $table->enum('staff_type', ['teacher', 'admin_staff', 'librarian', 'lab_assistant']);
            $table->json('professional_details')->nullable();
            $table->enum('role', ['staff', 'sub_admin', 'invigilator']);
            $table->text('password');
            $table->enum('login_method', ['password', 'otp'])->default('password');
            $table->boolean('two_factor')->default(true);
            $table->enum('status', ['pending_verification', 'approved', 'rejected'])->default('pending_verification');
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        // Do not drop shared production tables from this service.
    }
};
