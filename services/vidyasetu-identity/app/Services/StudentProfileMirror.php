<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared-DB mirror of roster fields into student_profiles.
 * Identity owns users; student-service owns profiles — keep grade/school in sync when identity writes.
 */
class StudentProfileMirror
{
    /**
     * @param  list<string>  $fields
     */
    public function syncFromUser(User $user, array $fields = ['school_id', 'grade', 'phone_number', 'status', 'admission_number']): void
    {
        if (! Schema::hasTable('student_profiles')) {
            return;
        }

        $payload = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $user->getAttributes())) {
                $payload[$field] = $user->getAttribute($field);
            }
        }

        if ($payload === []) {
            return;
        }

        $now = now();
        $existing = DB::table('student_profiles')->where('user_id', $user->id)->exists();

        if ($existing) {
            DB::table('student_profiles')->where('user_id', $user->id)->update(array_merge($payload, [
                'updated_at' => $now,
            ]));

            return;
        }

        DB::table('student_profiles')->insert(array_merge([
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'status' => $user->status ?: 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ], $payload));
    }
}
