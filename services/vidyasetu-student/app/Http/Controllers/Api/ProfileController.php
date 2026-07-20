<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $student->load('school:id,name');

        return response()->json([
            'success' => true,
            'profile' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'mobile' => $student->mobile,
                'grade' => $student->grade,
                'school_id' => $student->school_id,
                'school_name' => $student->school?->name,
                'photo' => $student->photo,
                'status' => $student->status,
            ],
        ]);
    }

    public function instructions(Request $request): JsonResponse
    {
        $student = $this->student($request);

        $generalInstructions = DB::table('settings')->where('key', 'student_instructions')->value('value');
        if (empty($generalInstructions)) {
            $defaultRulesJson = DB::table('settings')->where('key', 'default_exam_rules')->value('value');
            if ($defaultRulesJson) {
                $decoded = json_decode((string) $defaultRulesJson, true);
                $generalInstructions = $decoded['default_instructions'] ?? null;
            }
        }

        $school = $student->school;
        $schoolInstructions = null;
        if ($school && $school->exam_rules) {
            $rules = is_string($school->exam_rules) ? json_decode($school->exam_rules, true) : $school->exam_rules;
            $schoolInstructions = is_array($rules) ? ($rules['default_instructions'] ?? null) : null;
        }

        return response()->json([
            'success' => true,
            'general_instructions' => $generalInstructions,
            'school_instructions' => $schoolInstructions,
            'school' => $school ? [
                'id' => $school->id,
                'name' => $school->name,
            ] : null,
        ]);
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
