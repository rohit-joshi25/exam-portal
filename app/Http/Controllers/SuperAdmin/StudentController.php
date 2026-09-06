<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Exceptions\ExamServiceException;
use App\Exceptions\StudentServiceException;
use App\Models\User;
use App\Models\School;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStream;
use App\Services\Exam\ExamServiceClient;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->superAdminListStudents(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    array_filter([
                        'search' => $request->query('search'),
                        'school_id' => $request->query('school_id'),
                        'status' => $request->query('status'),
                        'grade' => $request->query('grade'),
                        'page' => $request->query('page'),
                        'per_page' => 15,
                    ], fn ($value) => $value !== null && $value !== ''),
                );

                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $students = $this->hydrateStudentPaginator($request, $result['body']);
                    $schools = collect($result['body']['schools'] ?? [])
                        ->map(fn (array $row): School => $this->hydrateSchoolFromRow($row));
                    $grades = collect($result['body']['grades'] ?? []);

                    return view('superadmin.students.index', compact('students', 'schools', 'grades'));
                }

                Log::warning('SuperAdmin student list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for SA list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $query = User::where('role', 'student')->with('school');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('admission_number', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhereHas('school', function ($school) use ($search) {
                      $school->where('name', 'like', "%{$search}%")
                          ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->grade);
        }

        $students = $query->latest()->paginate(15);
        $schools = School::where('status', 'active')->get();
        $grades = User::where('role', 'student')
            ->whereNotNull('grade')
            ->where('grade', '!=', '')
            ->distinct()
            ->orderBy('grade')
            ->pluck('grade');

        return view('superadmin.students.index', compact('students', 'schools', 'grades'));
    }

    public function show(Request $request, $id)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->superAdminShowStudent(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $id,
                );

                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $student = $this->hydrateUser($result['body']['student'] ?? []);
                    $schools = collect($result['body']['transfer_schools'] ?? [])
                        ->map(fn (array $row): School => $this->hydrateSchoolFromRow($row));
                    $exams = Exam::where('school_id', $student->school_id)->latest()->get();

                    return view('superadmin.students.show', compact('student', 'schools', 'exams'));
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('SuperAdmin student show micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for SA show, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = User::where('role', 'student')->with('school')->findOrFail($id);
        $schools = School::where('status', 'active')->where('id', '!=', $student->school_id)->get();

        // Fetch exams belonging to the student's institution for the reset attempt dropdown
        $exams = Exam::where('school_id', $student->school_id)->latest()->get();

        return view('superadmin.students.show', compact('student', 'schools', 'exams'));
    }

    public function toggleStatus(Request $request, $id)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->superAdminToggleStatus(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $id,
                );

                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', $result['body']['message'] ?? 'Student status updated successfully.');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('SuperAdmin toggle status micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for SA toggle, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = User::where('role', 'student')->findOrFail($id);
        $isBlocking = $student->status === 'active';
        $newStatus = $isBlocking ? 'inactive' : 'active';

        $updated = DB::table('users')
            ->where('id', $student->id)
            ->where('role', 'student')
            ->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

        $student->refresh();

        if ($isBlocking) {
            ExamAttempt::where('user_id', $student->id)
                ->where('status', 'in_progress')
                ->update([
                    'status' => 'terminated',
                    'submitted_at' => now(),
                    'terminated_reason' => 'Blocked by SuperAdmin',
                ]);
        }

        if (!$updated) {
            return back()->with('error', 'Student status update failed.');
        }

        return back()->with('success', 'Student status updated successfully.');
    }

    public function transfer(Request $request, $id)
    {
        $request->validate([
            'school_id' => 'required|exists:schools,id',
        ]);

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->superAdminTransfer(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $id,
                    ['school_id' => (int) $request->school_id],
                );

                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', $result['body']['message'] ?? 'Student transferred successfully.');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('SuperAdmin transfer micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for SA transfer, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = User::where('role', 'student')->findOrFail($id);
        $student->school_id = $request->school_id;
        $student->save();

        return back()->with('success', 'Student transferred successfully.');
    }

    public function resetExam(Request $request, $id)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
        ]);

        $student = User::where('role', 'student')->findOrFail($id);

        try {
            $result = $this->exams->superAdminResetStudentExam(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $student->id,
                (int) $request->exam_id,
            );

            if (! empty($result['refreshed_token'])) {
                $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
            }
            if (! empty($result['refreshed_refresh_token'])) {
                $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
            }

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', $result['body']['message'] ?? 'Exam attempt reset successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to reset exam attempt.');
        } catch (ExamServiceException $e) {
            DB::transaction(function () use ($student, $request) {
                $attempts = ExamAttempt::where('user_id', $student->id)
                    ->where('exam_id', $request->exam_id)
                    ->get();

                foreach ($attempts as $attempt) {
                    $attempt->answers()->delete();
                    $attempt->violations()->delete();
                    ExamStream::where('attempt_id', $attempt->id)->delete();
                    $attempt->delete();
                }
            });

            return back()->with('success', 'Exam attempt reset successfully.');
        }
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'selected_students' => 'required|array',
            'selected_students.*' => 'exists:users,id',
            'action' => 'required|in:block,unblock,transfer',
            'transfer_school_id' => 'required_if:action,transfer|nullable|exists:schools,id',
        ]);

        if ($this->students->isEnabled()) {
            try {
                $payload = [
                    'selected_students' => $request->selected_students,
                    'action' => $request->action,
                ];

                if ($request->action === 'transfer') {
                    $payload['transfer_school_id'] = $request->transfer_school_id;
                }

                $result = $this->students->superAdminBulkAction(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $payload,
                );

                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', $result['body']['message'] ?? 'Action completed.');
                }

                Log::warning('SuperAdmin bulk action micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for SA bulk action, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $students = User::whereIn('id', $request->selected_students)->where('role', 'student');

        switch ($request->action) {
            case 'block':
                $students->update(['status' => 'inactive']);
                $message = 'Selected students have been blocked.';
                break;
            case 'unblock':
                $students->update(['status' => 'active']);
                $message = 'Selected students have been unblocked.';
                break;
            case 'transfer':
                if ($request->transfer_school_id) {
                    $students->update(['school_id' => $request->transfer_school_id]);
                    $message = 'Selected students have been transferred.';
                } else {
                    return back()->with('error', 'Please select an institution to transfer to.');
                }
                break;
        }

        return back()->with('success', $message ?? 'Action completed.');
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
            (int) ($meta['per_page'] ?? 15),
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
        $schoolRow = null;
        if (isset($row['school']) && is_array($row['school'])) {
            $schoolRow = $row['school'];
            unset($row['school']);
        }

        $user = new User;
        $user->forceFill($row);
        $user->exists = true;

        if ($schoolRow !== null) {
            $user->setRelation('school', $this->hydrateSchoolFromRow($schoolRow));
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateSchoolFromRow(array $row): School
    {
        $school = new School;
        $school->forceFill($row);
        $school->exists = true;

        return $school;
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
