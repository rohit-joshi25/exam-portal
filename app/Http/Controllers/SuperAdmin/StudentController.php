<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Exceptions\ExamServiceException;
use App\Models\User;
use App\Models\School;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStream;
use App\Services\Exam\ExamServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function index(Request $request)
    {
        $query = User::where('role', 'student')->with('school');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $students = $query->latest()->paginate(15);
        $schools = School::where('status', 'active')->get();

        return view('superadmin.students.index', compact('students', 'schools'));
    }

    public function show($id)
    {
        $student = User::where('role', 'student')->with('school')->findOrFail($id);
        $schools = School::where('status', 'active')->where('id', '!=', $student->school_id)->get();
        
        // Fetch exams belonging to the student's school for the reset attempt dropdown
        $exams = Exam::where('school_id', $student->school_id)->latest()->get();

        return view('superadmin.students.show', compact('student', 'schools', 'exams'));
    }

    public function toggleStatus($id)
    {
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
        $actualStatus = DB::table('users')->where('id', $student->id)->value('status');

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

        archive_superadmin_bulk_payload('student-bulk-action', [
            'selected_students' => $request->input('selected_students'),
            'action' => $request->input('action'),
            'transfer_school_id' => $request->input('transfer_school_id'),
        ], (int) auth('superadmin')->id());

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
                    return back()->with('error', 'Please select a school to transfer to.');
                }
                break;
        }

        return back()->with('success', $message ?? 'Action completed.');
    }
}
