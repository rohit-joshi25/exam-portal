<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\UserExamAnswer;
use App\Services\Exam\ExamServiceClient;
use Illuminate\Http\Request;

class AdminResultController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function pending(Request $request)
    {
        $admin = auth('admin')->user();

        $query = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'));

        if (! $request->filled('exam')) {
            $exams = $query->get()->groupBy(fn ($item) => $item->exam_id);

            return view('admin.results.pending', compact('exams'));
        }

        $exam = Exam::query()
            ->where('school_id', $admin->school_id)
            ->findOrFail((int) $request->exam);

        $attempts = $query
            ->where('exam_id', $exam->id)
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.results.pending', compact('attempts', 'exam'));
    }

    public function approve(Request $request, $id)
    {
        try {
            $result = $this->exams->adminApproveAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
            $this->syncTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', $result['body']['message'] ?? 'Result approved successfully');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to approve result.');
        } catch (ExamServiceException $e) {
            $attempt = ExamAttempt::with('exam')->findOrFail($id);
            if ($attempt->exam?->exam_type === 'mock') {
                return back()->with('error', 'Mock exam results cannot be approved.');
            }
            $attempt->update([
                'approval_status' => 'approved',
                'approved_by' => auth('admin')->id(),
                'approved_at' => now(),
            ]);

            return back()->with('success', 'Result approved successfully');
        }
    }

    public function reject(Request $request, $id)
    {
        try {
            $result = $this->exams->adminRejectAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
            $this->syncTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return back()->with('success', $result['body']['message'] ?? 'Result rejected');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to reject result.');
        } catch (ExamServiceException $e) {
            $attempt = ExamAttempt::with('exam')->findOrFail($id);
            if ($attempt->exam?->exam_type === 'mock') {
                return back()->with('error', 'Mock exam results cannot be rejected.');
            }
            $attempt->update([
                'approval_status' => 'rejected',
                'approved_by' => auth('admin')->id(),
                'approved_at' => now(),
            ]);

            return back()->with('success', 'Result rejected');
        }
    }

    public function bulkApprove(Request $request)
    {
        $validated = $request->validate([
            'attempt_ids' => ['required', 'array', 'min:1'],
            'attempt_ids.*' => ['integer'],
        ]);

        $admin = auth('admin')->user();
        $approved = 0;
        $skipped = 0;

        foreach (collect($validated['attempt_ids'])->unique() as $id) {
            $attempt = ExamAttempt::with('exam')
                ->where('school_id', $admin->school_id)
                ->whereKey((int) $id)
                ->first();

            if (
                $attempt === null
                || $attempt->approval_status !== 'pending'
                || $attempt->submitted_at === null
                || $attempt->exam?->exam_type === 'mock'
            ) {
                $skipped++;
                continue;
            }

            $ok = false;
            try {
                $result = $this->exams->adminApproveAttempt(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    (int) $attempt->id,
                );
                $this->syncTokens($request, $result);
                $ok = ($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false);
            } catch (ExamServiceException $e) {
                $ok = false;
            }

            if (! $ok) {
                $attempt->update([
                    'approval_status' => 'approved',
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ]);
            }

            $approved++;
        }

        $message = "Approved {$approved} result(s).";
        if ($skipped > 0) {
            $message .= " Skipped {$skipped}.";
        }

        return back()->with('success', $message);
    }

    public function list(Request $request)
    {
        $query = ExamAttempt::with(['user', 'exam'])
            ->where('approval_status', 'approved');

        $attempts = $query->get();

        if (! $request->filled('class')) {
            $classes = $attempts
                ->groupBy(fn ($item) => $item->exam->class);

            return view('admin.results.list', compact('classes'));
        }

        $class = $request->class;

        $students = $attempts
            ->where('exam.class', $class)
            ->groupBy('user_id');

        return view('admin.results.list', compact('students', 'class'));
    }

    public function attempts(Request $request)
    {
        $admin = auth('admin')->user();
        $query = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'));

        $attempts = $query->get();

        if (! $request->filled('class')) {
            $classes = $attempts
                ->groupBy(fn ($item) => $item->exam->class);

            return view('admin.results.attempts', compact('classes'));
        }

        $class = $request->class;

        $students = $attempts
            ->where('exam.class', $class)
            ->groupBy('user_id');

        return view('admin.results.attempts', compact('students', 'class'));
    }

    public function viewAttempt($id)
    {
        $attempt = ExamAttempt::with(['user', 'exam', 'answers'])->findOrFail($id);

        $questionIds = json_decode($attempt->question_order, true);

        $questions = \App\Models\Question::whereIn('id', $questionIds)->get();

        return view('admin.results.view-attempt', compact(
            'attempt',
            'questions'
        ));
    }

    public function markCorrect($id)
    {
        $answer = UserExamAnswer::with('question', 'attempt')->findOrFail($id);

        $answer->update([
            'is_correct' => 1,
            'marks_awarded' => $answer->question->marks,
            'admin_checked' => 1,
        ]);

        $this->recalculateScore($answer->attempt);

        return response()->json([
            'status' => 'correct',
            'marks' => $answer->question->marks,
        ]);
    }

    public function markWrong($id)
    {
        $answer = UserExamAnswer::with('question', 'attempt')->findOrFail($id);

        $answer->update([
            'is_correct' => 0,
            'marks_awarded' => 0,
            'admin_checked' => 1,
        ]);

        $this->recalculateScore($answer->attempt);

        return response()->json([
            'status' => 'wrong',
        ]);
    }

    private function recalculateScore($attempt)
    {
        $total = $attempt->answers()->sum('marks_awarded');

        $attempt->update([
            'score' => $total,
        ]);
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
