<?php

namespace App\Services;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Dual-write student profile fields to student_profiles + users (compat).
 */
class StudentProfileWriter
{
    /**
     * @param  array<string, mixed>  $profileFields
     */
    public function sync(User $student, array $profileFields): StudentProfile|null
    {
        $allowed = [
            'school_id',
            'admission_number',
            'grade',
            'phone_number',
            'aadhar_number',
            'address',
            'photo',
            'status',
        ];

        $data = array_intersect_key($profileFields, array_flip($allowed));
        if ($data === []) {
            return $this->find($student);
        }

        $student->fill($data);
        $student->save();

        if (! Schema::hasTable('student_profiles')) {
            return null;
        }

        return StudentProfile::query()->updateOrCreate(
            ['user_id' => $student->id],
            array_merge($data, [
                'school_id' => $data['school_id'] ?? $student->school_id,
                'status' => $data['status'] ?? $student->status ?? 'active',
            ])
        );
    }

    public function find(User $student): ?StudentProfile
    {
        if (! Schema::hasTable('student_profiles')) {
            return null;
        }

        return StudentProfile::query()->where('user_id', $student->id)->first();
    }

    public function softDelete(User $student): void
    {
        $student->delete();

        if (Schema::hasTable('student_profiles')) {
            StudentProfile::query()->where('user_id', $student->id)->delete();
        }
    }
}
