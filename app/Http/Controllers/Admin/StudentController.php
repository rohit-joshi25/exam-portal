<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\ExamServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Mail\StudentCreated;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStream;
use App\Models\School;
use App\Models\User;
use App\Services\Auth\IdentityAuthClient;
use App\Services\Exam\ExamServiceClient;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly StudentServiceClient $students,
        private readonly ExamServiceClient $exams,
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
                    ->orWhere('admission_number', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->grade);
        }

        $students = $query
            ->latest()
            ->paginate(10);

        $grades = User::where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade');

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

    /**
     * Store a newly created student in storage.
     */
    public function store(Request $request)
    {
        $schoolId = auth('admin')->user()->school_id;
        $this->normalizeStudentEmailInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ], [
            'email.required' => 'Student email address is required.',
            'email.email' => 'Enter a valid student email address.',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = store_admin_upload($request->file('photo'), $schoolId, 'students/photos');
        }

        if ($this->students->isEnabled()) {
            try {
                $createPayload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'phone_number' => $validated['phone_number'],
                    'address' => $validated['address'],
                    'grade' => $validated['grade'] ?? null,
                    'admission_number' => $validated['admission_number'] ?? null,
                    'aadhar_number' => $validated['aadhar_number'] ?? null,
                ];
                if ($photoPath !== null) {
                    $createPayload['photo'] = $photoPath;
                }

                $result = $this->students->adminCreateStudent(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $createPayload,
                );

                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    // Welcome is emitted by student-service on create (BUG-047).
                    // Keep BFF send only when micro did not confirm email delivery.
                    $mailed = (bool) ($result['body']['welcome_emailed'] ?? false);
                    if (! $mailed) {
                        $mailed = $this->sendStudentWelcome(
                            $validated['email'],
                            $validated['name'],
                            $validated['password'],
                        );
                    }

                    return redirect()->route('admin.students.create')
                        ->with('success', $mailed
                            ? 'Student added successfully. A welcome email was sent.'
                            : 'Student added successfully. Welcome email could not be sent.');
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

        $student = User::findOrFail((int) ($result['body']['id'] ?? 0));
        $student->update([
            'photo' => $photoPath,
            'phone_number' => $validated['phone_number'],
            'aadhar_number' => $validated['aadhar_number'],
            'address' => $validated['address'],
            'admission_number' => $admissionNumber,
            'grade' => $validated['grade'],
        ]);

        $mailed = $this->sendStudentWelcome(
            $validated['email'],
            $validated['name'],
            $validated['password'],
        );

        return redirect()->route('admin.students.create')
            ->with('success', $mailed
                ? 'Student added successfully. A welcome email was sent.'
                : 'Student added successfully. Welcome email could not be sent.');
    }

    /**
     * Resource `show` — redirect to edit (list uses edit; avoids 500 on /admin/students/{id}).
     */
    public function show(Request $request, string $student)
    {
        return redirect()->route('admin.students.edit', $student);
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

    /**
     * Update the specified student in storage.
     */
    public function update(Request $request, string $id)
    {
        $this->normalizeStudentEmailInput($request);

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

        // Masked aadhar from student-service (********1234) or blank = keep existing; do not re-validate/overwrite.
        $aadharInput = $request->input('aadhar_number');
        if (! is_string($aadharInput)
            || $aadharInput === ''
            || str_contains($aadharInput, '*')
            || ! preg_match('/^\d{12}$/', $aadharInput)
        ) {
            $request->merge(['aadhar_number' => null]);
        }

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
        ], [
            'email.required' => 'Student email address is required.',
            'email.email' => 'Enter a valid student email address.',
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
                    'address' => $validated['address'],
                ];

                if (! empty($validated['aadhar_number'])) {
                    $payload['aadhar_number'] = $validated['aadhar_number'];
                }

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
            'address' => $validated['address'],
        ];

        if (! empty($validated['aadhar_number'])) {
            $data['aadhar_number'] = $validated['aadhar_number'];
        }

        if (! empty($validated['password'])) {
            try {
                $result = $this->identity->adminResetStudentPassword(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $student->id,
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

        if ($photoPath !== null) {
            $data['photo'] = $photoPath;
        }

        $student->update($data);

        return redirect()->route('admin.students.edit', $student->id)->with('success', 'Student updated successfully.');
    }

    /**
     * Block or unblock a student immediately (no Super Admin approval).
     */
    public function toggleStatus(Request $request, string $id)
    {
        $actor = auth('admin')->user();
        abort_unless($actor?->canManageStudents(), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:block,unblock'],
        ]);

        $student = User::query()
            ->where('role', 'student')
            ->where('school_id', $actor->school_id)
            ->findOrFail($id);

        $newStatus = $validated['action'] === 'block' ? 'inactive' : 'active';
        $isBlocked = in_array((string) $student->status, ['inactive', 'blocked'], true);

        if ($validated['action'] === 'block' && $isBlocked) {
            return back()->with('error', 'This student is already blocked / inactive.');
        }

        if ($validated['action'] === 'unblock' && ! $isBlocked) {
            return back()->with('error', 'This student is already active.');
        }

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->adminUpdateStudent(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $id,
                    ['status' => $newStatus],
                );
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $label = $newStatus === 'inactive' ? 'blocked' : 'unblocked';

                    return back()->with('success', "Student {$label} successfully.");
                }

                Log::warning('Admin student toggle micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for toggle, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student->update(['status' => $newStatus]);
        $label = $newStatus === 'inactive' ? 'blocked' : 'unblocked';

        return back()->with('success', "Student {$label} successfully.");
    }

    /**
     * Show the form for bulk creating students.
     */
    public function bulkCreate()
    {
        return view('admin.students.bulk_create');
    }

    /**
     * Store multiple students from CSV.
     */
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

        if (($handle = fopen($file->getPathname(), 'r')) !== false) {

            DB::beginTransaction();

            try {
                $header = fgetcsv($handle);

                $imported = 0;
                $skipped = 0;
                $failed = 0;
                $pendingStudents = [];
                $rowMeta = [];

                // Find last admission number for this institution
                $lastAdmission = User::where('school_id', $schoolId)
                    ->whereNotNull('admission_number')
                    ->orderByDesc('id')
                    ->value('admission_number');
                    $prefix = '';
                    $number = 1;
                    $padding = 0;
                if ($lastAdmission) {
                    preg_match('/(\D*)(\d+)$/', $lastAdmission, $matches);

                    if ($matches) {
                        $prefix = $matches[1];
                        $number = (int) $matches[2] + 1;
                        $padding = strlen($matches[2]);
                    }
                }

                while (($data = fgetcsv($handle, 1000, ",")) !== false) {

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

                    if (User::where('email', trim($data[1]))->exists()) {
                        $skipped++;
                        continue;
                    }

                    // CSV admission
                    $csvAdmission = isset($data[5]) ? trim($data[5]) : null;

                    // Generate admission properly
                    $admissionNumber = $this->generateAdmissionNumber($schoolId, $csvAdmission);

            $email = strtolower(trim((string) $data[1]));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failed++;
                continue;
            }

            $pendingStudents[] = [
                        'name' => trim($data[0]),
                        'email' => $email,
                        'password' => trim($data[2]),
                    ];
                    $rowMeta[$email] = [
                        'phone_number' => trim($data[3]),
                        'address' => trim($data[4]),
                        'admission_number' => $admissionNumber,
                        'grade' => isset($data[6]) ? trim($data[6]) : null,
                        'aadhar_number' => isset($data[7]) ? trim($data[7]) : null,
                    ];
                }

                if ($pendingStudents === []) {
                    DB::commit();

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
                    DB::rollBack();

                    return back()->with('error', 'Password service is temporarily unavailable. Please try again later.');
                }

                $this->syncAdminRefreshedTokens($request, $result);
                if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                    DB::rollBack();

                    return back()->with('error', $result['body']['message'] ?? 'Bulk student import failed.');
                }

                $skipped += count($result['body']['skipped'] ?? []);
                $failed += count($result['body']['failed'] ?? []);

                foreach ($result['body']['created'] ?? [] as $created) {
                    $email = (string) ($created['email'] ?? '');
                    $meta = $rowMeta[$email] ?? null;
                    if ($meta === null) {
                        continue;
                    }

                    User::whereKey((int) ($created['id'] ?? 0))->update([
                        'phone_number' => $meta['phone_number'],
                        'address' => $meta['address'],
                        'admission_number' => $meta['admission_number'],
                        'grade' => $meta['grade'],
                        'aadhar_number' => $meta['aadhar_number'],
                    ]);

                    $plainPassword = collect($pendingStudents)->firstWhere('email', $email)['password'] ?? null;
                    if (is_string($plainPassword) && $plainPassword !== '') {
                        $this->sendStudentWelcome($email, (string) ($created['name'] ?? $email), $plainPassword);
                    }

                    $imported++;
                }

                DB::commit();

                return redirect()->route('admin.students.index')->with('bulk_report', [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'failed' => $failed
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', 'Import error: ' . $e->getMessage());
            } finally {
                fclose($handle);
            }
        }

        return back()->with('error', 'Could not open the uploaded file.');
    }

    /**
     * Download a sample CSV file for bulk import.
     */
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

    /**
     * Show the batch assignment page.
     */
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

    /**
     * Process bulk batch update.
     */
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

    private function sendStudentWelcome(string $email, string $name, string $password): bool
    {
        $school = auth('admin')->user()?->school;
        $loginUrl = route('student.login');
        $schoolName = $school instanceof School ? (string) $school->name : config('app.name');
        $schoolCode = $school instanceof School ? (string) ($school->code ?? '') : '';

        try {
            $notifications = app(\App\Services\Notification\NotificationServiceClient::class);
            if ($notifications->isEnabled()) {
                $result = $notifications->emitEvent([
                    'event' => 'student.welcome',
                    'name' => $name,
                    'email' => $email,
                    'login_email' => $email,
                    'temporary_password' => $password,
                    'school_name' => $schoolName,
                    'school_code' => $schoolCode,
                    'login_url' => $loginUrl,
                ]);

                if (($result['status'] ?? 500) < 300 && ($result['body']['success'] ?? false)) {
                    return true;
                }

                Log::warning('Student welcome via notification-service failed, falling back to local mail', [
                    'email' => $email,
                    'status' => $result['status'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Notification service unavailable for student welcome, falling back to local mail', [
                'email' => $email,
                'message' => $e->getMessage(),
            ]);
        }

        try {
            Mail::to($email)->send(new StudentCreated($name, $email, $password, $school instanceof School ? $school : null));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Student welcome email failed', [
                'email' => $email,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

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

    private function normalizeStudentEmailInput(Request $request): void
    {
        if ($request->has('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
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

    public function resetAttemptForm(Request $request)
    {
        $admin = auth('admin')->user();

        $query = ExamAttempt::query()
            ->with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->whereHas('user', fn ($q) => $q->where('role', 'student')->where('school_id', $admin->school_id))
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id));

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($term) {
                $builder->whereHas('user', function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('admission_number', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('roll_no', 'like', "%{$term}%");
                })->orWhereHas('exam', function ($q) use ($term) {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%");
                });
            });
        }

        if ($request->filled('exam_id')) {
            $query->where('exam_id', (int) $request->query('exam_id'));
        }

        if ($request->filled('status') && in_array($request->query('status'), ['in_progress', 'submitted', 'terminated', 'completed'], true)) {
            $status = $request->query('status');
            if ($status === 'submitted') {
                $query->whereNotNull('submitted_at');
            } else {
                $query->where('status', $status);
            }
        }

        $attempts = $query->latest('id')->paginate(20)->withQueryString();

        $exams = Exam::query()
            ->where('school_id', $admin->school_id)
            ->orderByDesc('id')
            ->get(['id', 'title', 'class', 'subject', 'status']);

        $summary = [
            'total' => ExamAttempt::query()->where('school_id', $admin->school_id)->count(),
            'in_progress' => ExamAttempt::query()->where('school_id', $admin->school_id)->where('status', 'in_progress')->count(),
            'submitted' => ExamAttempt::query()->where('school_id', $admin->school_id)->whereNotNull('submitted_at')->count(),
        ];

        return view('admin.students.reset-attempt', compact('attempts', 'exams', 'summary'));
    }

    public function resetAttempt(Request $request)
    {
        $admin = auth('admin')->user();

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'exam_id' => ['required', 'integer'],
        ]);

        $student = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereKey((int) $validated['user_id'])
            ->firstOrFail();

        $exam = Exam::query()
            ->where('school_id', $admin->school_id)
            ->whereKey((int) $validated['exam_id'])
            ->firstOrFail();

        $attemptIds = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->pluck('id');

        if ($attemptIds->isEmpty()) {
            return back()->with('error', 'No attempt found for this student and exam.');
        }

        try {
            $result = $this->exams->adminResetStudentExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $student->id,
                (int) $exam->id,
            );

            if (! empty($result['refreshed_token'])) {
                $request->session()->put('admin_auth_token', $result['refreshed_token']);
            }
            if (! empty($result['refreshed_refresh_token'])) {
                $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $this->purgeSideEffectsByAttemptIds($attemptIds->all());

                return back()->with('success', $result['body']['message'] ?? 'Exam attempt reset successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to reset exam attempt.');
        } catch (ExamServiceException $e) {
            Log::warning('Exam service unavailable for admin reset attempt, falling back to DB', [
                'message' => $e->getMessage(),
                'user_id' => $student->id,
                'exam_id' => $exam->id,
            ]);

            $this->purgeLocalAttemptFully((int) $student->id, (int) $exam->id);

            return back()->with('success', 'Exam attempt reset successfully.');
        }
    }

    /**
     * @param  list<int>  $attemptIds
     */
    private function purgeSideEffectsByAttemptIds(array $attemptIds): void
    {
        if ($attemptIds === []) {
            return;
        }

        if (class_exists(ExamStream::class)) {
            ExamStream::whereIn('attempt_id', $attemptIds)->delete();
        }

        DB::table('exam_violations')->whereIn('attempt_id', $attemptIds)->delete();
    }

    private function purgeLocalAttemptFully(int $userId, int $examId): void
    {
        DB::transaction(function () use ($userId, $examId) {
            $attempts = ExamAttempt::query()
                ->where('user_id', $userId)
                ->where('exam_id', $examId)
                ->get();

            foreach ($attempts as $attempt) {
                $attempt->answers()->delete();
                $attempt->violations()->delete();
                if (class_exists(ExamStream::class)) {
                    ExamStream::where('attempt_id', $attempt->id)->delete();
                }
                $attempt->delete();
            }
        });
    }
}
