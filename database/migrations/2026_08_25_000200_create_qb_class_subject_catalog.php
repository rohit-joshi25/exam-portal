<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('qb_classes')) {
            Schema::create('qb_classes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('name', 50);
                $table->timestamps();
                $table->unique(['school_id', 'name']);
            });
        }

        if (! Schema::hasTable('qb_subjects')) {
            Schema::create('qb_subjects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('class_name', 50);
                $table->string('name', 100);
                $table->timestamps();
                $table->unique(['school_id', 'class_name', 'name'], 'qb_subjects_school_class_name_unique');
                $table->index(['school_id', 'class_name']);
            });
        }

        // Seed from existing questions so folders appear immediately.
        if (Schema::hasTable('questions')) {
            $pairs = DB::table('questions')
                ->select('school_id', 'class', 'subject')
                ->whereNotNull('class')
                ->where('class', '!=', '')
                ->groupBy('school_id', 'class', 'subject')
                ->get();

            $now = now();
            foreach ($pairs as $row) {
                $schoolId = (int) $row->school_id;
                $class = trim((string) $row->class);
                if ($class === '') {
                    continue;
                }

                DB::table('qb_classes')->insertOrIgnore([
                    'school_id' => $schoolId,
                    'name' => $class,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $subject = trim((string) ($row->subject ?? ''));
                if ($subject === '') {
                    continue;
                }

                DB::table('qb_subjects')->insertOrIgnore([
                    'school_id' => $schoolId,
                    'class_name' => $class,
                    'name' => $subject,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qb_subjects');
        Schema::dropIfExists('qb_classes');
    }
};
