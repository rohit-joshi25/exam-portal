<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
    ) {}

    public function index(Request $request)
    {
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

        $grades = User::where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade');

        return view('admin.students.index', compact('students', 'grades'));
    }
    public function create()
    {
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
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = store_admin_upload($request->file('photo'), $schoolId, 'students/photos');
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

        return redirect()->route('admin.students.create')
            ->with('success', 'Student added successfully.');
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(string $id)
    {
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
        $student = User::where('role', 'student')
            ->where('school_id', auth('admin')->user()->school_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $student->id],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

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

        if (!empty($validated['password'])) {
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

        if ($request->hasFile('photo')) {
            if ($student->photo && Storage::disk('public')->exists($student->photo)) {
                Storage::disk('public')->delete($student->photo);
            }
            $data['photo'] = store_admin_upload(
                $request->file('photo'),
                (int) auth('admin')->user()->school_id,
                'students/photos',
            );
        }

        $student->update($data);

        return redirect()->route('admin.students.edit', $student->id)->with('success', 'Student updated successfully.');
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

        $schoolId = auth('admin')->user()->school_id;
        $file = $request->file('file');

        archive_bulk_upload($schoolId, 'students', $file, (int) auth('admin')->id());

        if (($handle = fopen($file->getPathname(), 'r')) !== false) {

            DB::beginTransaction();

            try {
                $header = fgetcsv($handle);

                $imported = 0;
                $skipped = 0;
                $failed = 0;
                $pendingStudents = [];
                $rowMeta = [];

                // Find last admission number for this school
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

                    $email = trim($data[1]);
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

        $admin = auth('admin')->user();
        archive_bulk_payload((int) $admin->school_id, 'student-batch-grade', [
            'student_ids' => $request->input('student_ids'),
            'grade' => $request->input('grade'),
        ], (int) $admin->id);

        User::whereIn('id', $request->student_ids)->update(['grade' => $request->grade]);

        return back()->with('success', 'Batch/Grade assigned successfully to selected students.');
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
