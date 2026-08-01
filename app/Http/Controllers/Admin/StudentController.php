<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Services\Auth\IdentityAuthClient;
use App\Services\Student\StudentServiceClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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
        $body = $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminListStudents($token, $refresh, array_filter([
                'search' => $request->string('search')->toString() ?: null,
                'grade' => $request->string('grade')->toString() ?: null,
                'page' => $request->integer('page') ?: null,
                'per_page' => 10,
            ], fn ($v) => $v !== null && $v !== ''))
        );

        $students = $this->studentPaginator($request, $body['students'] ?? [], $body['meta'] ?? []);
        $grades = collect($body['grades'] ?? []);

        return view('admin.students.index', compact('students', 'grades'));
    }

    public function create(Request $request)
    {
        $body = $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminNextAdmissionNumber($token, $refresh)
        );

        $grades = collect($body['grades'] ?? []);
        $nextAdmissionNumber = (string) ($body['admission_number'] ?? '');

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
            $photoPath = store_admin_upload(
                $request->file('photo'),
                (int) auth('admin')->user()->school_id,
                'students/photos'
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

    public function edit(Request $request, string $id)
    {
        $body = $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminShowStudent($token, $refresh, (int) $id)
        );

        $student = (object) ($body['student'] ?? []);

        return view('admin.students.edit', compact('student'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'admission_number' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
            'phone_number' => ['required', 'digits:10'],
            'aadhar_number' => ['nullable', 'digits:12'],
            'address' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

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

        if ($request->hasFile('photo')) {
            $data['photo'] = store_admin_upload(
                $request->file('photo'),
                (int) auth('admin')->user()->school_id,
                'students/photos',
            );
        }

        $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminUpdateStudent($token, $refresh, (int) $id, $data),
            [200]
        );

        return redirect()->route('admin.students.edit', $id)->with('success', 'Student updated successfully.');
    }

    public function bulkCreate()
    {
        return view('admin.students.bulk_create');
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $schoolId = (int) auth('admin')->user()->school_id;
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
        $body = $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminListStudents($token, $refresh, array_filter([
                'search' => $request->string('search')->toString() ?: null,
                'page' => $request->integer('page') ?: null,
                'per_page' => 50,
            ], fn ($v) => $v !== null && $v !== ''))
        );

        $students = $this->studentPaginator($request, $body['students'] ?? [], $body['meta'] ?? []);

        return view('admin.students.batch_assignment', compact('students'));
    }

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

        $this->callStudentJson(
            $request,
            fn (string $token, string $refresh) => $this->students->adminBatchUpdateGrade($token, $refresh, [
                'student_ids' => $request->input('student_ids'),
                'grade' => $request->input('grade'),
            ]),
            [200]
        );

        return back()->with('success', 'Batch/Grade assigned successfully to selected students.');
    }

    /**
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @param  list<int>  $okStatuses
     * @return array<string, mixed>
     */
    private function callStudentJson(Request $request, callable $call, array $okStatuses = [200]): array
    {
        if (! $this->students->isEnabled()) {
            abort(503, 'Student service is disabled.');
        }

        $token = (string) $request->session()->get('admin_auth_token', '');
        $refresh = (string) $request->session()->get('admin_refresh_token', '');
        if ($token === '') {
            abort(503, 'Student session token missing. Please log in again.');
        }

        try {
            $result = $call($token, $refresh);
        } catch (StudentServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncAdminRefreshedTokens($request, $result);

        if (! in_array((int) ($result['status'] ?? 0), $okStatuses, true) || ! ($result['body']['success'] ?? false)) {
            if ((int) ($result['status'] ?? 0) === 422) {
                throw ValidationException::withMessages(
                    $result['body']['errors'] ?? ['email' => $result['body']['message'] ?? 'Validation failed.']
                );
            }
            abort(503, $result['body']['message'] ?? 'Student service is unavailable.');
        }

        return $result['body'];
    }

    /**
     * @param  list<array<string,mixed>>  $items
     * @param  array{current_page?:int,per_page?:int,total?:int}  $meta
     */
    private function studentPaginator(Request $request, array $items, array $meta): LengthAwarePaginator
    {
        $page = (int) ($meta['current_page'] ?? 1);
        $perPage = (int) ($meta['per_page'] ?? 10);
        $total = (int) ($meta['total'] ?? count($items));

        return new LengthAwarePaginator(
            $this->studentObjects($items),
            $total,
            max(1, $perPage),
            max(1, $page),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function studentObjects(array $rows): Collection
    {
        return collect($rows)->map(function ($row) {
            $object = json_decode(json_encode($row));
            if (isset($object->created_at) && is_string($object->created_at)) {
                $object->created_at = Carbon::parse($object->created_at);
            }
            if (isset($object->updated_at) && is_string($object->updated_at)) {
                $object->updated_at = Carbon::parse($object->updated_at);
            }

            return $object;
        });
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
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
}
