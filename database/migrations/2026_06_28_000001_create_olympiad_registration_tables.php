<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('exam_mode', 20)->default('school')->after('exam_type');
            $table->uuid('registration_token')->nullable()->unique()->after('exam_mode');
            $table->boolean('registration_enabled')->default(false)->after('registration_token');
            $table->decimal('registration_fee', 10, 2)->default(0)->after('registration_enabled');
            $table->timestamp('registration_opens_at')->nullable()->after('registration_fee');
            $table->timestamp('registration_closes_at')->nullable()->after('registration_opens_at');
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->string('active_payment_gateway', 20)->nullable()->after('status');
        });

        Schema::create('admin_payment_gateway_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->string('gateway', 20);
            $table->text('credentials');
            $table->boolean('is_configured')->default(false);
            $table->timestamps();

            $table->unique(['admin_id', 'gateway']);
        });

        Schema::create('exam_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exam_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registration_no', 40)->nullable();
            $table->uuid('resume_token')->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->string('grade')->nullable();
            $table->string('school_name')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->json('form_data')->nullable();
            $table->string('step', 20)->default('details');
            $table->string('payment_status', 20)->default('pending');
            $table->string('payment_gateway', 20)->nullable();
            $table->string('payment_order_id')->nullable();
            $table->string('payment_transaction_id')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('exam_slot_id')->nullable()->constrained('exam_slots')->nullOnDelete();
            $table->timestamp('slot_assigned_at')->nullable();
            $table->foreignId('slot_assigned_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('source', 20)->default('student');
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_id', 'registration_no']);
            $table->unique(['exam_id', 'email']);
            $table->unique(['exam_id', 'phone']);
            $table->index(['exam_id', 'payment_status']);
        });

        Schema::create('student_login_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('otp', 10);
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_login_otps');
        Schema::dropIfExists('exam_registrations');
        Schema::dropIfExists('exam_slots');
        Schema::dropIfExists('admin_payment_gateway_credentials');

        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('active_payment_gateway');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'exam_mode',
                'registration_token',
                'registration_enabled',
                'registration_fee',
                'registration_opens_at',
                'registration_closes_at',
            ]);
        });
    }
};
