<?php

use App\Models\ExamViolation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_violations', function (Blueprint $table) {
            $table->string('reference_no', 32)->nullable()->unique()->after('type');
        });

        ExamViolation::query()
            ->orderBy('id')
            ->each(function (ExamViolation $violation) {
                $date = $violation->occurred_at?->format('Ymd') ?? $violation->created_at->format('Ymd');
                $violation->updateQuietly([
                    'reference_no' => sprintf('VIO-%s-%06d', $date, $violation->id),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('exam_violations', function (Blueprint $table) {
            $table->dropColumn('reference_no');
        });
    }
};
