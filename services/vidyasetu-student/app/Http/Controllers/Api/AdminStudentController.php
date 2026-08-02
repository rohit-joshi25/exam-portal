<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminStudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);
        $perPage = min(100, max(1, (int) $request->integer('per_page', 10)));

        $query = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->string('grade')->toString());
        }

        $students = $query->latest()->paginate($perPage);

        $grades = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade')
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'students' => collect($students->items())->map(fn (User $s) => $this->serializeStudent($s))->all(),
            'grades' => $grades,
            'meta' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);

        return response()->json([
            'success' => true,
            'student' => $this->serializeStudent($student),
        ]);
    }

    public function nextAdmissionNumber(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        return response()->json([
            'success' => true,
            'admission_number' => $this->generateAdmissionNumber((int) $admin->school_id),
            'grades' => User::query()
                ->where('school_id', $admin->school_id)
                ->whereNotNull('grade')
                ->where('grade', '!=', '')
                ->distinct()
                ->orderBy('grade')
                ->pluck('grade')
                ->values()
                ->all(),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($student->id),
            ],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'required', 'in:active,inactive'],
            'phone_number' => ['sometimes', 'required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'photo' => ['nullable', 'string', 'max:500'],
        ]);

        if (array_key_exists('admission_number', $validated) && ($validated['admission_number'] ?? null)) {
            $validated['admission_number'] = $this->generateAdmissionNumber(
                (int) $admin->school_id,
                $validated['admission_number']
            );
        }

        $student->fill($validated);
        $student->save();

        return response()->json([
            'success' => true,
            'student' => $this->serializeStudent($student->fresh()),
        ]);
    }

    public function applyProfile(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'string', 'max:500'],
        ]);

        $admissionNumber = $this->generateAdmissionNumber(
            (int) $admin->school_id,
            $validated['admission_number'] ?? null
        );

        $student->fill([
            'photo' => $validated['photo'] ?? $student->photo,
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'] ?? null,
            'address' => $validated['address'],
            'admission_number' => $admissionNumber,
            'grade' => $validated['grade'] ?? null,
        ]);
        $student->save();

        return response()->json([
            'success' => true,
            'student' => $this->serializeStudent($student->fresh()),
        ]);
    }

    public function bulkApplyProfiles(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'profiles' => ['required', 'array', 'min:1'],
            'profiles.*.id' => ['required', 'integer'],
            'profiles.*.phone_number' => ['required', 'digits:10'],
            'profiles.*.address' => ['required', 'string', 'max:1000'],
            'profiles.*.admission_number' => ['nullable', 'string', 'max:50'],
            'profiles.*.grade' => ['nullable', 'string', 'max:50'],
            'profiles.*.aadhar_number' => ['nullable', 'digits:12'],
        ]);

        $updated = 0;
        $failed = [];

        foreach ($validated['profiles'] as $profile) {
            $student = User::query()
                ->where('role', 'student')
                ->where('school_id', $admin->school_id)
                ->whereKey((int) $profile['id'])
                ->first();

            if (! $student) {
                $failed[] = ['id' => $profile['id'], 'message' => 'Student not found.'];
                continue;
            }

            $student->fill([
                'phone_number' => $profile['phone_number'],
                'address' => $profile['address'],
                'admission_number' => $this->generateAdmissionNumber(
                    (int) $admin->school_id,
                    $profile['admission_number'] ?? null
                ),
                'grade' => $profile['grade'] ?? null,
                'aadhar_number' => $profile['aadhar_number'] ?? null,
            ]);
            $student->save();
            $updated++;
        }

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'failed' => $failed,
        ]);
    }

    public function batchUpdateGrade(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer'],
            'grade' => ['required', 'string', 'max:50'],
        ]);

        $count = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereIn('id', $validated['student_ids'])
            ->update(['grade' => $validated['grade']]);

        return response()->json([
            'success' => true,
            'updated' => $count,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);
        $student->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully.',
        ]);
    }

    private function adminOrFail(Request $request): Admin
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            abort(403, 'School context required.');
        }

        return $admin;
    }

    private function schoolStudentOrFail(Request $request, int $id): User
    {
        $admin = $this->adminOrFail($request);

        return User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeStudent(User $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'role' => $student->role,
            'school_id' => $student->school_id,
            'status' => $student->status,
            'grade' => $student->grade,
            'admission_number' => $student->admission_number,
            'phone_number' => $student->phone_number,
            'aadhar_number' => $student->aadhar_number,
            'address' => $student->address,
            'photo' => $student->photo,
            'created_at' => optional($student->created_at)?->toIso8601String(),
            'updated_at' => optional($student->updated_at)?->toIso8601String(),
        ];
    }

    private function generateAdmissionNumber(int $schoolId, ?string $manualInput = null): string
    {
        $school = School::query()->find($schoolId);
        $schoolCode = $school->code ?? 'SCH';

        if (! empty($manualInput)) {
            if (str_starts_with($manualInput, $schoolCode.'-')) {
                return $manualInput;
            }

            return $schoolCode.'-'.$manualInput;
        }

        $prefix = $schoolCode.'-';

        $lastStudent = User::query()
            ->where('school_id', $schoolId)
            ->where('admission_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->first();

        if (! $lastStudent) {
            return $prefix.'0001';
        }

        preg_match('/-([A-Za-z]*)(\d+)$/', (string) $lastStudent->admission_number, $matches);

        if ($matches) {
            $text = $matches[1];
            $number = (int) $matches[2] + 1;

            return $prefix.$text.str_pad((string) $number, strlen($matches[2]), '0', STR_PAD_LEFT);
        }

        return $prefix.'0001';
    }
}
