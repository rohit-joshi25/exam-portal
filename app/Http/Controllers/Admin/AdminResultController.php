<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\UserExamAnswer;
use App\Services\Exam\ExamServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminResultController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function pending(Request $request)
    {
        try {
            $result = $this->exams->adminPendingResults(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                [
                    'page' => $request->query('page', 1),
                    'per_page' => 20,
                ],
            );
            $this->syncTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $items = collect($result['body']['data'] ?? [])
                    ->map(function ($row) {
                        return ExamAttempt::with(['user', 'exam'])->find($row['id'] ?? 0);
                    })
                    ->filter()
                    ->values();

                $meta = $result['body']['meta'] ?? [];
                $attempts = new LengthAwarePaginator(
                    $items,
                    (int) ($meta['total'] ?? $items->count()),
                    (int) ($meta['per_page'] ?? 20),
                    (int) ($meta['current_page'] ?? 1),
                    ['path' => $request->url(), 'query' => $request->query()]
                );

                return view('admin.results.pending', compact('attempts'));
            }
        } catch (ExamServiceException $e) {
            // fall through to local DB
        }

        $admin = auth('admin')->user();
        $attempts = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->latest()
            ->paginate(20);

        return view('admin.results.pending', compact('attempts'));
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
        $query = ExamAttempt::with(['user', 'exam'])
            ->whereNotNull('submitted_at');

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
