<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\School;
use App\Models\User;
use App\Services\IdentityClient;
use App\Services\MediaClient;
use App\Services\NotificationClient;
use App\Services\StudentProfileWriter;
use App\Services\VirusScanClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdminStudentController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
        private readonly MediaClient $media,
        private readonly StudentProfileWriter $profiles,
        private readonly VirusScanClient $virusScan,
        private readonly NotificationClient $notifications,
    ) {}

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
                    ->orWhere('admission_number', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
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

    /**
     * Create credentials via identity, then apply student-owned profile fields.
     */
    public function store(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            // BFF may send a media:/path string over JSON, or multipart file.
            'photo' => ['nullable'],
        ]);

        try {
            $created = $this->identity->createStudent($this->bearer($request), [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 502);
        }

        $studentId = (int) ($created['id'] ?? 0);
        $student = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->find($studentId);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Identity created the user but it is not visible for this school yet.',
                'id' => $studentId,
            ], 502);
        }

        $photoRef = $this->resolvePhotoRef($request, $admin, $student, $validated['photo'] ?? null);

        $this->profiles->sync($student, [
            'admission_number' => $this->generateAdmissionNumber(
                (int) $admin->school_id,
                $validated['admission_number'] ?? null
            ),
            'grade' => $validated['grade'] ?? null,
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'] ?? null,
            'address' => $validated['address'],
            'photo' => $photoRef,
            'status' => 'active',
            'school_id' => (int) $admin->school_id,
        ]);

        $student = $student->fresh();
        $welcomeEmailed = $this->emitStudentWelcome(
            $admin,
            (string) $student->name,
            (string) $student->email,
            (string) $validated['password'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Student created successfully.',
            'welcome_emailed' => $welcomeEmailed,
            'student' => $this->serializeStudent($student),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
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
            // BFF may send a media:/path string over JSON, or multipart file.
            'photo' => ['nullable'],
        ]);

        // Ignore masked / incomplete aadhar so password-only updates do not wipe PII.
        if (array_key_exists('aadhar_number', $validated)) {
            $aadhar = $validated['aadhar_number'];
            if (! is_string($aadhar) || $aadhar === '' || str_contains($aadhar, '*') || ! preg_match('/^\d{12}$/', $aadhar)) {
                unset($validated['aadhar_number']);
            }
        }

        if (array_key_exists('name', $validated) || array_key_exists('email', $validated)) {
            $student->fill(array_intersect_key($validated, array_flip(['name', 'email'])));
            $student->save();
        }

        if (array_key_exists('admission_number', $validated) && ($validated['admission_number'] ?? null)) {
            $validated['admission_number'] = $this->generateAdmissionNumber(
                (int) $admin->school_id,
                $validated['admission_number'],
                (int) $student->id
            );
        }

        if ($request->hasFile('photo') || (array_key_exists('photo', $validated) && is_string($validated['photo'] ?? null) && $validated['photo'] !== '')) {
            $validated['photo'] = $this->resolvePhotoRef($request, $admin, $student, $validated['photo'] ?? null);
        } else {
            unset($validated['photo']);
        }

        $this->profiles->sync($student, array_intersect_key($validated, array_flip([
            'admission_number', 'grade', 'status', 'phone_number', 'aadhar_number', 'address', 'photo', 'school_id',
        ])));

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
            'photo' => ['nullable'],
        ]);

        $photo = $this->resolvePhotoRef($request, $admin, $student, $validated['photo'] ?? null);

        $this->profiles->sync($student, [
            'photo' => $photo,
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'] ?? null,
            'address' => $validated['address'],
            'admission_number' => $this->generateAdmissionNumber(
                (int) $admin->school_id,
                $validated['admission_number'] ?? null,
                (int) $student->id
            ),
            'grade' => $validated['grade'] ?? null,
            'school_id' => (int) $admin->school_id,
        ]);

        return response()->json([
            'success' => true,
            'student' => $this->serializeStudent($student->fresh()),
        ]);
    }

    public function bulkApplyProfiles(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $validated = $request->validate([
            'profiles' => ['required', 'array', 'min:1', 'max:500'],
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

            try {
                $this->profiles->sync($student, [
                    'phone_number' => $profile['phone_number'],
                    'address' => $profile['address'],
                    'admission_number' => $this->generateAdmissionNumber(
                        (int) $admin->school_id,
                        $profile['admission_number'] ?? null,
                        (int) $student->id
                    ),
                    'grade' => $profile['grade'] ?? null,
                    'aadhar_number' => $profile['aadhar_number'] ?? null,
                    'school_id' => (int) $admin->school_id,
                ]);
                $updated++;
            } catch (ValidationException $e) {
                $failed[] = [
                    'id' => $profile['id'],
                    'message' => collect($e->errors())->flatten()->first() ?? 'Validation failed.',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'failed' => $failed,
        ]);
    }

    /**
     * CSV bulk: Name,Email,Password,Phone,Address,Admission,Grade,Aadhar
     * Credentials → identity; profiles → this service.
     */
    public function bulkImport(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);
        $maxKb = max(1, (int) config('student.bulk_import_max_kb', 2048));
        $maxRows = max(1, (int) config('student.bulk_import_max_rows', 500));

        $request->validate([
            'file' => "required|file|mimes:csv,txt|max:{$maxKb}",
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $this->virusScan->scanOrFail($file);

        $handle = fopen($file->getPathname(), 'r');
        if ($handle === false) {
            return response()->json(['success' => false, 'message' => 'Could not open uploaded file.'], 422);
        }

        $header = fgetcsv($handle);
        $rows = [];
        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($rows) >= $maxRows) {
                fclose($handle);

                return response()->json([
                    'success' => false,
                    'message' => "CSV exceeds max {$maxRows} data rows.",
                ], 422);
            }
            $rows[] = $data;
        }
        fclose($handle);

        $identityPayload = [];
        $profileByEmail = [];
        $failed = [];

        foreach ($rows as $index => $data) {
            $line = $index + 2;
            if (
                count($data) < 5
                || trim((string) ($data[0] ?? '')) === ''
                || trim((string) ($data[1] ?? '')) === ''
                || trim((string) ($data[2] ?? '')) === ''
                || trim((string) ($data[3] ?? '')) === ''
                || trim((string) ($data[4] ?? '')) === ''
            ) {
                $failed[] = ['line' => $line, 'message' => 'Missing required columns.'];
                continue;
            }

            $email = strtolower(trim((string) $data[1]));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failed[] = ['line' => $line, 'message' => 'Invalid email address.'];
                continue;
            }

            $identityPayload[] = [
                'name' => trim((string) $data[0]),
                'email' => $email,
                'password' => trim((string) $data[2]),
                'must_change_password' => true,
            ];
            $profileByEmail[$email] = [
                'phone_number' => preg_replace('/\D+/', '', trim((string) $data[3])),
                'address' => trim((string) $data[4]),
                'admission_number' => isset($data[5]) ? trim((string) $data[5]) : null,
                'grade' => isset($data[6]) ? trim((string) $data[6]) : null,
                'aadhar_number' => isset($data[7]) ? preg_replace('/\D+/', '', trim((string) $data[7])) : null,
            ];
        }

        if ($identityPayload === []) {
            return response()->json([
                'success' => false,
                'message' => 'No valid rows to import.',
                'failed' => $failed,
            ], 422);
        }

        try {
            $result = $this->identity->bulkCreateStudents($this->bearer($request), $identityPayload);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'failed' => $failed,
            ], $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 502);
        }

        $passwordByEmail = [];
        foreach ($identityPayload as $row) {
            $passwordByEmail[strtolower((string) ($row['email'] ?? ''))] = (string) ($row['password'] ?? '');
        }

        $profilesUpdated = 0;
        $welcomeEmailed = 0;
        foreach ($result['created'] as $created) {
            $email = strtolower((string) ($created['email'] ?? ''));
            $id = (int) ($created['id'] ?? 0);
            $profile = $profileByEmail[$email] ?? null;
            if (! $profile || $id <= 0) {
                continue;
            }

            $student = User::query()
                ->where('role', 'student')
                ->where('school_id', $admin->school_id)
                ->whereKey($id)
                ->first();

            if (! $student) {
                $failed[] = ['email' => $email, 'message' => 'Created in identity but not found for school.'];
                continue;
            }

            $phone = $profile['phone_number'] ?? '';
            if (strlen($phone) !== 10) {
                $failed[] = ['email' => $email, 'message' => 'Invalid phone; credentials created, profile skipped.'];
                continue;
            }

            try {
                $this->profiles->sync($student, [
                    'phone_number' => $phone,
                    'address' => $profile['address'],
                    'admission_number' => $this->generateAdmissionNumber(
                        (int) $admin->school_id,
                        $profile['admission_number'] ?: null
                    ),
                    'grade' => $profile['grade'] ?: null,
                    'aadhar_number' => ($profile['aadhar_number'] && strlen($profile['aadhar_number']) === 12)
                        ? $profile['aadhar_number']
                        : null,
                    'school_id' => (int) $admin->school_id,
                    'status' => 'active',
                ]);
                $profilesUpdated++;

                $tempPassword = $passwordByEmail[$email] ?? '';
                if ($tempPassword !== '' && $this->emitStudentWelcome(
                    $admin,
                    (string) ($created['name'] ?? $student->name),
                    $email,
                    $tempPassword,
                )) {
                    $welcomeEmailed++;
                }
            } catch (ValidationException $e) {
                $failed[] = [
                    'email' => $email,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Admission number conflict.',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'identity' => $result,
            'profiles_updated' => $profilesUpdated,
            'welcome_emailed' => $welcomeEmailed,
            'failed' => array_merge($failed, $result['failed'] ?? [], $result['skipped'] ?? []),
            'header' => $header,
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

        $students = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereIn('id', $validated['student_ids'])
            ->get();

        foreach ($students as $student) {
            $this->profiles->sync($student, [
                'grade' => $validated['grade'],
                'school_id' => (int) $admin->school_id,
            ]);
        }

        return response()->json([
            'success' => true,
            'updated' => $students->count(),
        ]);
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $this->schoolStudentOrFail($request, $id);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        try {
            $this->identity->resetStudentPassword($this->bearer($request), $id, [
                'password' => $validated['password'],
                'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Student password reset via identity-service.',
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $student = $this->schoolStudentOrFail($request, $id);
        $this->profiles->softDelete($student);

        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully.',
        ]);
    }

    /**
     * Prefer multipart upload; otherwise accept a BFF-provided media:/path string.
     */
    private function resolvePhotoRef(Request $request, Admin $admin, User $student, mixed $incoming = null): ?string
    {
        if ($request->hasFile('photo')) {
            return $this->storePhoto($request, $admin, $student);
        }

        if (is_string($incoming) && $incoming !== '') {
            return $incoming;
        }

        return $student->photo;
    }

    private function storePhoto(Request $request, Admin $admin, User $student): ?string
    {
        if (! $request->hasFile('photo')) {
            return $student->photo;
        }

        $file = $request->file('photo');
        if ($this->media->isEnabled()) {
            $uploaded = $this->media->uploadFile(
                $file,
                'student_photo',
                (int) $admin->school_id,
                'photo',
                User::class,
                $student->id,
            );

            return $uploaded['asset_id'] !== '' ? 'media:'.$uploaded['asset_id'] : $student->photo;
        }

        return $file->store("schools/{$admin->school_id}/students/photos", 'public');
    }

    private function bearer(Request $request): string
    {
        $header = (string) $request->header('Authorization', '');

        return str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : '';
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
            'aadhar_number' => $student->aadhar_number
                ? '********'.substr((string) $student->aadhar_number, -4)
                : null,
            'address' => $student->address,
            'photo' => $student->photo,
            'created_at' => optional($student->created_at)?->toIso8601String(),
            'updated_at' => optional($student->updated_at)?->toIso8601String(),
        ];
    }

    private function generateAdmissionNumber(int $schoolId, ?string $manualInput = null, ?int $ignoreUserId = null): string
    {
        return DB::transaction(function () use ($schoolId, $manualInput, $ignoreUserId) {
            $school = School::query()->find($schoolId);
            $schoolCode = $school->code ?? 'SCH';
            $prefix = $schoolCode.'-';

            if (! empty($manualInput)) {
                $candidate = str_starts_with($manualInput, $prefix)
                    ? $manualInput
                    : $prefix.$manualInput;

                $taken = User::query()
                    ->where('school_id', $schoolId)
                    ->where('admission_number', $candidate)
                    ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                    ->lockForUpdate()
                    ->exists();

                if ($taken) {
                    throw ValidationException::withMessages([
                        'admission_number' => ["Admission number {$candidate} is already used in this school."],
                    ]);
                }

                return $candidate;
            }

            // Serialize auto-allocation for this school.
            User::query()
                ->where('school_id', $schoolId)
                ->where('admission_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('admission_number');

            $numbers = User::query()
                ->where('school_id', $schoolId)
                ->where('admission_number', 'like', $prefix.'%')
                ->pluck('admission_number');

            $max = 0;
            $width = 4;
            foreach ($numbers as $admissionNumber) {
                if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $admissionNumber, $matches)) {
                    $max = max($max, (int) $matches[1]);
                    $width = max($width, strlen($matches[1]));
                }
            }

            do {
                $max++;
                $candidate = $prefix.str_pad((string) $max, $width, '0', STR_PAD_LEFT);
                $taken = $numbers->contains($candidate);
            } while ($taken);

            return $candidate;
        });
    }

    private function emitStudentWelcome(Admin $admin, string $name, string $email, string $password): bool
    {
        $school = School::query()->find($admin->school_id);

        $result = $this->notifications->emitEvent([
            'event' => 'student.welcome',
            'name' => $name,
            'email' => $email,
            'login_email' => $email,
            'temporary_password' => $password,
            'school_name' => $school?->name ?? config('app.name', 'VidyaSetu'),
            'school_code' => (string) ($school?->code ?? ''),
            'login_url' => (string) config('student.student_login_url'),
        ]);

        return (bool) ($result['ok'] ?? false);
    }
}
