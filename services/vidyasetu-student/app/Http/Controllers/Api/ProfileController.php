<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MediaClient;
use App\Services\StudentProfileWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function __construct(
        private readonly StudentProfileWriter $profiles,
        private readonly MediaClient $media,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $student->load('school:id,name');

        return response()->json([
            'success' => true,
            'profile' => $this->serialize($student),
        ]);
    }

    /**
     * Student self-service: limited fields only (not grade / admission / email / status).
     */
    public function update(Request $request): JsonResponse
    {
        $student = $this->student($request);

        $validated = $request->validate([
            'phone_number' => ['sometimes', 'required', 'digits:10'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'photo' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $this->storePhoto($request, $student);
        }

        $this->profiles->sync($student, array_merge(
            array_intersect_key($validated, array_flip(['phone_number', 'address', 'photo'])),
            ['school_id' => $student->school_id]
        ));

        return response()->json([
            'success' => true,
            'profile' => $this->serialize($student->fresh('school:id,name')),
        ]);
    }

    /**
     * Dedicated multipart endpoint — browsers/PHP reliably send files on POST, not PUT.
     */
    public function updatePhoto(Request $request): JsonResponse
    {
        $student = $this->student($request);

        $request->validate([
            'photo' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $photo = $this->storePhoto($request, $student);
        $this->profiles->sync($student, [
            'photo' => $photo,
            'school_id' => $student->school_id,
        ]);

        return response()->json([
            'success' => true,
            'profile' => $this->serialize($student->fresh('school:id,name')),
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
        $maxViolations = null;
        if ($school && $school->exam_rules) {
            $rules = is_string($school->exam_rules) ? json_decode($school->exam_rules, true) : $school->exam_rules;
            if (is_array($rules)) {
                $schoolInstructions = $rules['default_instructions'] ?? null;
                if (isset($rules['max_violations']) && is_numeric($rules['max_violations'])) {
                    $maxViolations = max(0, min(20, (int) $rules['max_violations']));
                }
            }
        }

        if ($maxViolations === null) {
            $maxViolations = 3;
            $proctoring = DB::table('settings')->where('key', 'superadmin_proctoring_settings')->value('value');
            if ($proctoring) {
                $decoded = json_decode((string) $proctoring, true);
                if (is_array($decoded) && isset($decoded['warning_limit']) && is_numeric($decoded['warning_limit'])) {
                    $maxViolations = max(0, min(20, (int) $decoded['warning_limit']));
                }
            }
        }

        return response()->json([
            'success' => true,
            'general_instructions' => $generalInstructions,
            'school_instructions' => $schoolInstructions,
            'max_violations' => $maxViolations,
            'school' => $school ? [
                'id' => $school->id,
                'name' => $school->name,
            ] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $student): array
    {
        $aadhar = $student->aadhar_number ?: ($student->aadhaar_number ?? null);
        $aadhar = is_string($aadhar) && $aadhar !== '' ? $aadhar : null;

        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'mobile' => $student->mobile,
            'phone_number' => $student->phone_number,
            'aadhar_number' => $aadhar,
            'aadhaar_number' => $aadhar,
            'address' => $student->address,
            'grade' => $student->grade,
            'admission_number' => $student->admission_number,
            'school_id' => $student->school_id,
            'school_name' => $student->school?->name,
            'school' => $student->school ? [
                'id' => $student->school->id,
                'name' => $student->school->name,
            ] : null,
            'photo' => $student->photo,
            'status' => $student->status,
            'created_at' => optional($student->created_at)?->toIso8601String(),
            'updated_at' => optional($student->updated_at)?->toIso8601String(),
        ];
    }

    private function storePhoto(Request $request, User $student): ?string
    {
        $file = $request->file('photo');
        if ($file === null) {
            return $student->photo;
        }

        if ($this->media->isEnabled()) {
            $uploaded = $this->media->uploadFile(
                $file,
                'student_photo',
                (int) $student->school_id,
                'photo',
                User::class,
                $student->id,
            );

            return $uploaded && $uploaded['asset_id'] !== ''
                ? 'media:'.$uploaded['asset_id']
                : $student->photo;
        }

        return $file->store(
            "schools/{$student->school_id}/students/photos",
            'public'
        );
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
