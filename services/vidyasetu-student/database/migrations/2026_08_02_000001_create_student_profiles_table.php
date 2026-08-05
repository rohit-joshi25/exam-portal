<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Student-owned profile table. Dual-writes keep users.* in sync for identity/exam
 * until those services stop reading profile columns from users.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_profiles')) {
            Schema::create('student_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->string('admission_number')->nullable()->index();
                $table->string('grade')->nullable()->index();
                $table->string('phone_number', 20)->nullable();
                $table->string('aadhar_number', 20)->nullable();
                $table->text('address')->nullable();
                $table->string('photo', 500)->nullable();
                $table->string('status', 32)->default('active')->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('users')) {
            $rows = DB::table('users')
                ->where('role', 'student')
                ->select([
                    'id',
                    'school_id',
                    'admission_number',
                    'grade',
                    'phone_number',
                    'aadhar_number',
                    'address',
                    'photo',
                    'status',
                    'created_at',
                    'updated_at',
                ])
                ->get();

            foreach ($rows as $row) {
                DB::table('student_profiles')->updateOrInsert(
                    ['user_id' => $row->id],
                    [
                        'school_id' => $row->school_id,
                        'admission_number' => $row->admission_number,
                        'grade' => $row->grade,
                        'phone_number' => $row->phone_number,
                        'aadhar_number' => $row->aadhar_number,
                        'address' => $row->address,
                        'photo' => $row->photo,
                        'status' => $row->status ?? 'active',
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
