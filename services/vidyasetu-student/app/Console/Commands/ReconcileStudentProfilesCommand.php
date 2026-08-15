<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StudentProfileWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repair BUG-022: sync student_profiles from users (SoT for login/exams/elearning grade).
 */
class ReconcileStudentProfilesCommand extends Command
{
    protected $signature = 'students:reconcile-profiles {--dry-run : Report only}';

    protected $description = 'Sync student_profiles roster fields from users; create missing profile rows';

    public function handle(StudentProfileWriter $profiles): int
    {
        if (! Schema::hasTable('student_profiles')) {
            $this->error('student_profiles table missing.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $mismatched = DB::table('student_profiles as sp')
            ->join('users as u', 'u.id', '=', 'sp.user_id')
            ->whereRaw("IFNULL(sp.grade,'') <> IFNULL(u.grade,'')")
            ->count();

        $missing = User::query()
            ->where('role', 'student')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('student_profiles')
                    ->whereColumn('student_profiles.user_id', 'users.id');
            })
            ->count();

        $this->info("grade_mismatches={$mismatched} students_missing_profile={$missing}");

        if ($dry) {
            return self::SUCCESS;
        }

        $gradeFixed = DB::affectingStatement(
            "UPDATE student_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             SET sp.grade = u.grade, sp.updated_at = ?
             WHERE IFNULL(sp.grade,'') <> IFNULL(u.grade,'')",
            [now()]
        );

        $created = 0;
        User::query()
            ->where('role', 'student')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('student_profiles')
                    ->whereColumn('student_profiles.user_id', 'users.id');
            })
            ->orderBy('id')
            ->each(function (User $student) use ($profiles, &$created) {
                $profiles->sync($student, [
                    'school_id' => $student->school_id,
                    'admission_number' => $student->admission_number,
                    'grade' => $student->grade,
                    'phone_number' => $student->phone_number,
                    'aadhar_number' => $student->aadhar_number,
                    'address' => $student->address,
                    'photo' => $student->photo,
                    'status' => $student->status ?: 'active',
                ]);
                $created++;
            });

        $remaining = DB::table('student_profiles as sp')
            ->join('users as u', 'u.id', '=', 'sp.user_id')
            ->whereRaw("IFNULL(sp.grade,'') <> IFNULL(u.grade,'')")
            ->count();

        $this->info("grade_rows_updated={$gradeFixed} profiles_created={$created} remaining_mismatches={$remaining}");

        return $remaining === 0 ? self::SUCCESS : self::FAILURE;
    }
}
