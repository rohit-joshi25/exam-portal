<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Services\Auth\IdentityAuthClient;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminListStudents(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    array_filter([
                        'search' => $request->query('search'),
                        'grade' => $request->query('grade'),
                        'page' => $request->query('page'),
                        'per_page' => 10,
                    ], fn ($value) => $value !== null && $value !== ''),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $students = $this->hydrateStudentPaginator($request, $result['body']);
                    $grades = collect($result['body']['grades'] ?? []);

                    return view('admin.students.index', compact('students', 'grades'));
                }

                Log::warning('Admin student list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for admin list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        $query = User::where('role', 'student')
            ->where('school_id', $admin->school_id);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->grade);
        }

        $students = $query
            ->latest()
            ->paginate(10);

        $students = $this->studentPaginator($request, $body['students'] ?? [], $body['meta'] ?? []);
        $grades = collect($body['grades'] ?? []);

        return view('admin.students.index', compact('students', 'grades'));
    }

    public function create(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminNextAdmissionNumber(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $grades = collect($result['body']['grades'] ?? []);
                    $nextAdmissionNumber = $result['body']['admission_number'] ?? '';

                    return view('admin.students.create', compact('grades', 'nextAdmissionNumber'));
                }

                Log::warning('Admin next admission micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for next admission, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $schoolId = auth('admin')->user()->school_id;
        $grades = User::whereNotNull('grade')
            ->where('school_id', auth('admin')->user()->school_id)
            ->distinct()
            ->pluck('grade');

        $nextAdmissionNumber = $this->generateAdmissionNumber($schoolId);

        return view('admin.students.create', compact('grades', 'nextAdmissionNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = store_admin_upload($request->file('photo'), $schoolId, 'students/photos');
        }

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminCreateStudent(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    [
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => $validated['password'],
                        'phone_number' => $validated['phone_number'],
                        'address' => $validated['address'],
                        'grade' => $validated['grade'] ?? null,
                        'admission_number' => $validated['admission_number'] ?? null,
                        'aadhar_number' => $validated['aadhar_number'] ?? null,
                        'photo' => $photoPath,
                    ],
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('admin.students.create')
                        ->with('success', 'Student added successfully.');
                }

                Log::warning('Admin create student micro call failed, falling back to identity', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for create, falling back to identity', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        // Important logic
        if ($validated['admission_number']) {
            $admissionNumber = $validated['admission_number'];
        } else {
            $admissionNumber = $this->generateAdmissionNumber(
                $schoolId,
                $validated['admission_number'] ?? null
            );
        }

        try {
            $result = $this->identity->adminCreateStudent(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                ],
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'email' => $result['body']['message'] ?? 'Unable to create student.',
            ]);
        }

        $studentId = (int) ($result['body']['id'] ?? 0);
        $profile = $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminApplyStudentProfile($token, $refresh, $studentId, [
                'photo' => $photoPath,
                'phone_number' => $validated['phone_number'],
                'aadhar_number' => $validated['aadhar_number'] ?? null,
                'address' => $validated['address'],
                'admission_number' => $validated['admission_number'] ?? null,
                'grade' => $validated['grade'] ?? null,
            ]),
            [200]
        );

        if (! ($profile['success'] ?? false)) {
            abort(503, 'Student profile could not be saved via student service.');
        }

        return redirect()->route('admin.students.create')
            ->with('success', 'Student added successfully.');
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Request $request, string $id)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminShowStudent(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $student = $this->hydrateUser($result['body']['student'] ?? []);

                    return view('admin.students.edit', compact('student'));
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin show student micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for edit, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = User::where('role', 'student')
            ->where('school_id', auth('admin')->user()->school_id)
            ->findOrFail($id);

        return view('admin.students.edit', compact('student'));
    }

    public function update(Request $request, string $id)
    {
        $legacyStudent = null;
        if (! $this->students->isEnabled()) {
            $legacyStudent = User::where('role', 'student')
                ->where('school_id', auth('admin')->user()->school_id)
                ->findOrFail($id);
        } else {
            $legacyStudent = User::where('role', 'student')
                ->where('school_id', auth('admin')->user()->school_id)
                ->find($id);
        }

        $uniqueIgnore = $legacyStudent?->id ?? (int) $id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $uniqueIgnore],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            if ($legacyStudent?->photo && Storage::disk('public')->exists($legacyStudent->photo)) {
                Storage::disk('public')->delete($legacyStudent->photo);
            }
            $photoPath = store_admin_upload(
                $request->file('photo'),
                (int) auth('admin')->user()->school_id,
                'students/photos',
            );
        }

        if ($this->students->isEnabled()) {
            try {
                if (! empty($validated['password'])) {
                    $resetResult = $this->students->adminResetPassword(
                        $request->session()->get('admin_auth_token'),
                        $request->session()->get('admin_refresh_token'),
                        (int) $id,
                        ['password' => $validated['password']],
                    );

                    $this->syncAdminRefreshedTokens($request, $resetResult);

                    if (($resetResult['status'] ?? 500) === 422) {
                        $this->throwValidationFromMicroResult($resetResult);
                    }

                    if (($resetResult['status'] ?? 500) !== 200 || ! ($resetResult['body']['success'] ?? false)) {
                        throw ValidationException::withMessages([
                            'password' => $resetResult['body']['message'] ?? 'Unable to reset student password.',
                        ]);
                    }
                }

                $payload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'admission_number' => $validated['admission_number'],
                    'grade' => $validated['grade'],
                    'status' => $validated['status'],
                    'phone_number' => $validated['phone_number'],
                    'aadhar_number' => $validated['aadhar_number'],
                    'address' => $validated['address'],
                ];

                if ($photoPath !== null) {
                    $payload['photo'] = $photoPath;
                }

                $result = $this->students->adminUpdateStudent(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                    $payload,
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('admin.students.edit', $id)->with('success', 'Student updated successfully.');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin update student micro call failed, falling back to identity/DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for update, falling back to identity/DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = $legacyStudent ?? User::where('role', 'student')
            ->where('school_id', auth('admin')->user()->school_id)
            ->findOrFail($id);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'admission_number' => $validated['admission_number'],
            'grade' => $validated['grade'],
            'status' => $validated['status'],
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'],
            'address' => $validated['address'],
        ];

        if (! empty($validated['password'])) {
            try {
                $result = $this->identity->adminResetStudentPassword(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                    (string) $validated['password'],
                );
            } catch (IdentityServiceException $e) {
                throw ValidationException::withMessages([
                    'password' => 'Password service is temporarily unavailable. Please try again later.',
                ]);
            }

            $this->syncAdminRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                throw ValidationException::withMessages([
                    'password' => $result['body']['message'] ?? 'Unable to reset student password.',
                ]);
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'admission_number' => $validated['admission_number'],
            'grade' => $validated['grade'],
            'status' => $validated['status'],
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'],
            'address' => $validated['address'],
        ];

        if ($photoPath !== null) {
            $data['photo'] = $photoPath;
        }

        $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminUpdateStudent($token, $refresh, (int) $id, $data),
            [200]
        );

        return redirect()->route('admin.students.edit', $id)->with('success', 'Student updated successfully.');
    }

    /**
     * Show the form for bulk creating students.
     */
    public function bulkCreate()
    {
        return view('admin.students.bulk_create');
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminBulkImport(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $request->file('file'),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    return back()->with('error', $result['body']['message'] ?? 'Bulk student import failed.');
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $identity = $result['body']['identity'] ?? [];

                    return redirect()->route('admin.students.index')->with('bulk_report', [
                        'imported' => (int) ($result['body']['profiles_updated'] ?? count($identity['created'] ?? [])),
                        'skipped' => count($identity['skipped'] ?? []),
                        'failed' => count($result['body']['failed'] ?? []),
                    ]);
                }

                Log::warning('Admin bulk import micro call failed, falling back to identity', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for bulk import, falling back to identity', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $schoolId = auth('admin')->user()->school_id;
        $file = $request->file('file');

        archive_bulk_upload($schoolId, 'students', $file, (int) auth('admin')->id());

        if (($handle = fopen($file->getPathname(), 'r')) === false) {
            return back()->with('error', 'Could not open the uploaded file.');
        }

        try {
            $header = fgetcsv($handle);

            $imported = 0;
            $skipped = 0;
            $failed = 0;
            $pendingStudents = [];
            $rowMeta = [];

            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if (
                    count($data) < 5 ||
                    empty(trim($data[0])) ||
                    empty(trim($data[1])) ||
                    empty(trim($data[2])) ||
                    empty(trim($data[3])) ||
                    empty(trim($data[4]))
                ) {
                    $failed++;
                    continue;
                }

                $email = trim($data[1]);
                $pendingStudents[] = [
                    'name' => trim($data[0]),
                    'email' => $email,
                    'password' => trim($data[2]),
                ];
                $rowMeta[$email] = [
                    'phone_number' => trim($data[3]),
                    'address' => trim($data[4]),
                    'admission_number' => isset($data[5]) ? trim($data[5]) : null,
                    'grade' => isset($data[6]) ? trim($data[6]) : null,
                    'aadhar_number' => isset($data[7]) ? trim($data[7]) : null,
                ];
            }

            if ($pendingStudents === []) {
                return redirect()->route('admin.students.index')->with('bulk_report', [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'failed' => $failed,
                ]);
            }

            try {
                $result = $this->identity->adminBulkCreateStudents(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $pendingStudents,
                );
            } catch (IdentityServiceException $e) {
                return back()->with('error', 'Password service is temporarily unavailable. Please try again later.');
            }

            $this->syncAdminRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                return back()->with('error', $result['body']['message'] ?? 'Bulk student import failed.');
            }

            $skipped += count($result['body']['skipped'] ?? []);
            $failed += count($result['body']['failed'] ?? []);

            $profiles = [];
            foreach ($result['body']['created'] ?? [] as $created) {
                $email = (string) ($created['email'] ?? '');
                $meta = $rowMeta[$email] ?? null;
                if ($meta === null) {
                    continue;
                }

                $profiles[] = array_merge($meta, ['id' => (int) ($created['id'] ?? 0)]);
            }

            if ($profiles !== []) {
                $profileResult = $this->callStudentJson(
                    $request,
                    fn (string $token, string $refresh) => $this->students->adminBulkApplyProfiles($token, $refresh, [
                        'profiles' => $profiles,
                    ]),
                    [200]
                );
                $imported += (int) ($profileResult['updated'] ?? count($profiles));
                $failed += count($profileResult['failed'] ?? []);
            }

            return redirect()->route('admin.students.index')->with('bulk_report', [
                'imported' => $imported,
                'skipped' => $skipped,
                'failed' => $failed,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Import error: '.$e->getMessage());
        } finally {
            fclose($handle);
        }
    }

    public function downloadSample()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="student_import_sample.csv"',
        ];

        $columns = ['Name', 'Email', 'Password', 'Phone Number', 'Address', 'Admission Number', 'Grade', 'Aadhar Number'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['John Doe', 'john.doe@example.com', 'Password@123', '9876543210', '123 Main St, City', 'ADM001', '10', '123456789012']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function batchAssign(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminListStudents(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    array_filter([
                        'search' => $request->query('search'),
                        'page' => $request->query('page'),
                        'per_page' => 50,
                    ], fn ($value) => $value !== null && $value !== ''),
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $students = $this->hydrateStudentPaginator($request, $result['body']);

                    return view('admin.students.batch_assignment', compact('students'));
                }

                Log::warning('Admin batch assign list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for batch assign, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        $query = User::where('role', 'student')
            ->where('school_id', $admin->school_id);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->paginate(50);

        return view('admin.students.batch_assignment', compact('students'));
    }

    public function batchUpdate(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'grade' => 'required|string|max:50',
        ]);

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminBatchGrade(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    [
                        'student_ids' => $request->student_ids,
                        'grade' => $request->grade,
                    ],
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Batch/Grade assigned successfully to selected students.');
                }

                Log::warning('Admin batch grade micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for batch grade, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        User::where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereIn('id', $request->student_ids)
            ->update(['grade' => $request->grade]);

        return back()->with('success', 'Batch/Grade assigned successfully to selected students.');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateStudentPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['students'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): User => $this->hydrateUser($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 10),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateUser(array $row): User
    {
        $user = new User;
        $user->forceFill($row);
        $user->exists = true;

        return $user;
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'email' => $result['body']['message'] ?? 'Validation failed.',
        ]);
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    private function generateAdmissionNumber($schoolId, $manualInput = null)
    {
        $school = School::find($schoolId);
        $schoolCode = $school->code ?? 'SCH';

        // If admin enters manual admission
        if (!empty($manualInput)) {
            if (str_starts_with($manualInput, $schoolCode . '-')) {
                return $manualInput;
            }

            return $schoolCode . '-' . $manualInput;
        }

        $prefix = $schoolCode . '-';

        $lastStudent = User::where('school_id', $schoolId)
            ->where('admission_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        if (!$lastStudent) {
            return $prefix . '0001';
        }

        // Extract TEXT + NUMBER
        preg_match('/-([A-Za-z]*)(\d+)$/', $lastStudent->admission_number, $matches);

        if ($matches) {
            $text = $matches[1];   // AMD
            $number = (int) $matches[2] + 1; // 0021 -> 22

            return $prefix . $text . str_pad($number, strlen($matches[2]), '0', STR_PAD_LEFT);
        }

        return $prefix . '0001';
    }
}
