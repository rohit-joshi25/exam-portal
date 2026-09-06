<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\UserExamAnswer;
use App\Services\Exam\ExamServiceClient;
use App\Services\ExamNotificationService;
use Illuminate\Http\Request;

class AdminResultController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function pending(Request $request)
    {
        $admin = auth('admin')->user();

        $base = ExamAttempt::query()
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'));

        $summary = [
            'pending' => (clone $base)->count(),
            'exams' => (clone $base)->distinct('exam_id')->count('exam_id'),
            'approved_today' => ExamAttempt::query()
                ->where('school_id', $admin->school_id)
                ->where('approval_status', 'approved')
                ->whereDate('approved_at', today())
                ->count(),
        ];

        $query = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereNotNull('submitted_at')
            ->whereHas('exam', function ($q) use ($request) {
                $q->where('exam_type', '!=', 'mock');
                if ($request->filled('q')) {
                    $term = trim((string) $request->query('q'));
                    $q->where(function ($inner) use ($term) {
                        $inner->where('title', 'like', "%{$term}%")
                            ->orWhere('subject', 'like', "%{$term}%")
                            ->orWhere('class', 'like', "%{$term}%");
                    });
                }
                if ($request->filled('class')) {
                    $q->where('class', $request->query('class'));
                }
            });

        if (! $request->filled('exam')) {
            $exams = $query->latest('submitted_at')->get()->groupBy(fn ($item) => $item->exam_id);
            $classes = ExamAttempt::query()
                ->where('school_id', $admin->school_id)
                ->where('approval_status', 'pending')
                ->whereNotNull('submitted_at')
                ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
                ->with('exam:id,class')
                ->get()
                ->pluck('exam.class')
                ->filter()
                ->unique()
                ->sort()
                ->values();

            return view('admin.results.pending', compact('exams', 'summary', 'classes'));
        }

        $exam = Exam::query()
            ->where('school_id', $admin->school_id)
            ->findOrFail((int) $request->exam);

        if ($request->filled('student')) {
            $term = trim((string) $request->query('student'));
            $query->whereHas('user', function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('roll_no', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $attempts = $query
            ->where('exam_id', $exam->id)
            ->latest('submitted_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.results.pending', compact('attempts', 'exam', 'summary'));
    }

    public function approve(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::with('exam')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($attempt->exam?->exam_type === 'mock') {
            return back()->with('error', 'Mock exam results cannot be approved.');
        }

        try {
            $result = $this->exams->adminApproveAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
            $this->syncTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $attempt->refresh();
                app(ExamNotificationService::class)->notifyResultApproved($attempt);

                return back()->with('success', $result['body']['message'] ?? 'Result approved successfully');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to approve result.');
        } catch (ExamServiceException $e) {
            $attempt->update([
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);
            app(ExamNotificationService::class)->notifyResultApproved($attempt->fresh());

            return back()->with('success', 'Result approved successfully');
        }
    }

    public function reject(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::with('exam')
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($attempt->exam?->exam_type === 'mock') {
            return back()->with('error', 'Mock exam results cannot be rejected.');
        }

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
            $attempt->update([
                'approval_status' => 'rejected',
                'approved_by' => $admin->id,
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

            $attempt->refresh();
            app(ExamNotificationService::class)->notifyResultApproved($attempt);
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
        $admin = auth('admin')->user();

        $query = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'approved')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'));

        $summary = [
            'approved' => (clone $query)->count(),
            'students' => (clone $query)->distinct('user_id')->count('user_id'),
        ];

        $attempts = $query->latest('approved_at')->get();

        if (! $request->filled('class')) {
            $classes = $attempts->groupBy(fn ($item) => $item->exam->class ?? '—');

            return view('admin.results.list', compact('classes', 'summary'));
        }

        $class = $request->class;

        $students = $attempts
            ->filter(fn ($item) => (string) ($item->exam->class ?? '') === (string) $class)
            ->groupBy('user_id');

        return view('admin.results.list', compact('students', 'class', 'summary'));
    }

    /**
     * Zip parent-friendly marksheet PDFs for an entire class (approved attempts).
     */
    public function bulkDownloadMarksheets(Request $request)
    {
        $admin = auth('admin')->user();
        $class = trim((string) $request->query('class', ''));
        abort_if($class === '', 422, 'Class is required.');

        if (! class_exists(\ZipArchive::class)) {
            return back()->with('error', 'ZIP extension is not available on this server.');
        }

        $attempts = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'approved')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock')->where('class', $class))
            ->latest('approved_at')
            ->get()
            ->groupBy('user_id');

        if ($attempts->isEmpty()) {
            return back()->with('error', 'No approved marksheets found for this class.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'marks_');
        $zipPath = $tmp.'.zip';
        @unlink($tmp);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Unable to create marksheet archive.');
        }

        foreach ($attempts as $userId => $studentAttempts) {
            $student = $studentAttempts->first()->user;
            if (! $student) {
                continue;
            }
            $school = \App\Models\School::find($admin->school_id);
            $allAttempts = $studentAttempts->values();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.exams.marksheet_pdf', compact(
                'student',
                'allAttempts',
                'school'
            ))->setPaper('a4');

            $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) ($student->name ?: 'student_'.$userId));
            $zip->addFromString($safeName.'_Class'.$class.'_Marksheet.pdf', $pdf->output());
        }

        $zip->close();

        return response()->download($zipPath, 'Class_'.$class.'_Marksheets.zip')->deleteFileAfterSend(true);
    }

    public function attempts(Request $request)
    {
        $admin = auth('admin')->user();

        $base = ExamAttempt::query()
            ->where('school_id', $admin->school_id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'));

        $summary = [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->where('approval_status', 'pending')->count(),
            'approved' => (clone $base)->where('approval_status', 'approved')->count(),
            'rejected' => (clone $base)->where('approval_status', 'rejected')->count(),
        ];

        $query = ExamAttempt::with(['user', 'exam'])
            ->where('school_id', $admin->school_id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', function ($q) use ($request) {
                $q->where('exam_type', '!=', 'mock');
                if ($request->filled('q')) {
                    $term = trim((string) $request->query('q'));
                    $q->where(function ($inner) use ($term) {
                        $inner->where('title', 'like', "%{$term}%")
                            ->orWhere('subject', 'like', "%{$term}%");
                    });
                }
            });

        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $request->query('status'));
        }

        $attempts = $query->latest('submitted_at')->get();

        if (! $request->filled('class')) {
            $classes = $attempts->groupBy(fn ($item) => $item->exam->class ?? '—');

            return view('admin.results.attempts', compact('classes', 'summary'));
        }

        $class = $request->class;

        if ($request->filled('student')) {
            $term = trim((string) $request->query('student'));
            $attempts = $attempts->filter(function ($item) use ($term) {
                $name = (string) ($item->user->name ?? '');
                $roll = (string) ($item->user->roll_no ?? '');

                return stripos($name, $term) !== false || stripos($roll, $term) !== false;
            });
        }

        $students = $attempts
            ->filter(fn ($item) => (string) ($item->exam->class ?? '') === (string) $class)
            ->groupBy('user_id');

        return view('admin.results.attempts', compact('students', 'class', 'summary'));
    }

    public function viewAttempt(Request $request, $id)
    {
        $admin = auth('admin')->user();

        $attempt = ExamAttempt::with(['user', 'exam', 'answers'])
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);

        if ($attempt->exam?->exam_type === 'mock') {
            abort(404);
        }

        $questionIds = $this->resolveQuestionIds($attempt);
        $byId = Question::query()->whereIn('id', $questionIds)->get()->keyBy('id');
        $questions = collect($questionIds)
            ->map(fn ($qid) => $byId->get((int) $qid))
            ->filter()
            ->values();

        $checkedCount = $attempt->answers->where('admin_checked', 1)->count();
        $answerCount = $attempt->answers->count();

        return view('admin.results.view-attempt', compact(
            'attempt',
            'questions',
            'checkedCount',
            'answerCount',
        ));
    }

    public function markCorrect(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $answer = UserExamAnswer::with(['question', 'attempt'])->findOrFail($id);
        abort_if((int) ($answer->attempt?->school_id) !== (int) $admin->school_id, 403);

        $answer->update([
            'is_correct' => 1,
            'marks_awarded' => $answer->question->marks ?? 0,
            'admin_checked' => 1,
        ]);

        $this->recalculateScore($answer->attempt);

        return response()->json([
            'status' => 'correct',
            'marks' => $answer->question->marks ?? 0,
            'score' => $answer->attempt->fresh()->score,
        ]);
    }

    public function markWrong(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $answer = UserExamAnswer::with(['question', 'attempt'])->findOrFail($id);
        abort_if((int) ($answer->attempt?->school_id) !== (int) $admin->school_id, 403);

        $answer->update([
            'is_correct' => 0,
            'marks_awarded' => 0,
            'admin_checked' => 1,
        ]);

        $this->recalculateScore($answer->attempt);

        return response()->json([
            'status' => 'wrong',
            'score' => $answer->attempt->fresh()->score,
        ]);
    }

    private function recalculateScore($attempt): void
    {
        $total = $attempt->answers()->sum('marks_awarded');

        $attempt->update([
            'score' => $total,
        ]);
    }

    /**
     * @return list<int>
     */
    private function resolveQuestionIds(ExamAttempt $attempt): array
    {
        $order = $attempt->question_order;

        if (is_string($order)) {
            $decoded = json_decode($order, true);
            $order = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($order) || $order === []) {
            $order = $attempt->answers->pluck('question_id')->all();
        }

        return collect($order)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function answerKey(Request $request)
    {
        $admin = auth('admin')->user();
        $exams = Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('exam_type', '!=', 'mock')
            ->latest()
            ->get(['id', 'title', 'class', 'subject', 'status', 'defer_answer_key', 'answer_key', 'answer_key_uploaded_at']);

        $examId = (int) $request->query('exam', 0);
        $examMeta = null;
        $questions = collect();

        if ($examId > 0) {
            try {
                $result = $this->exams->adminGetAnswerKey(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $examId,
                );
                $this->syncTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $examMeta = $result['body']['exam'] ?? null;
                    $questions = collect($result['body']['questions'] ?? []);
                } else {
                    return redirect()
                        ->route('admin.results.answer-key')
                        ->with('error', $result['body']['message'] ?? 'Unable to load answer key.');
                }
            } catch (ExamServiceException $e) {
                return redirect()
                    ->route('admin.results.answer-key')
                    ->with('error', 'Exam service unavailable.');
            }
        }

        return view('admin.results.answer-key', compact('exams', 'examId', 'examMeta', 'questions'));
    }

    public function saveAnswerKey(Request $request, int $exam)
    {
        $validated = $request->validate([
            'correct_option' => ['required', 'array'],
            're_evaluate' => ['nullable', 'boolean'],
        ]);

        $keys = [];
        foreach ($validated['correct_option'] as $questionId => $option) {
            if (is_array($option)) {
                $normalized = \App\Models\Question::normalizeOptionKey($option);
            } else {
                $normalized = \App\Models\Question::normalizeOptionKey($option);
            }
            if ($normalized === null) {
                continue;
            }
            $keys[] = [
                'question_id' => (int) $questionId,
                'correct_option' => $normalized,
            ];
        }

        if ($keys === []) {
            return back()->with('error', 'Select at least one correct option.')->withInput();
        }

        try {
            $result = $this->exams->adminPutAnswerKey(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $exam,
                [
                    'keys' => $keys,
                    'defer_answer_key' => true,
                    're_evaluate' => $request->boolean('re_evaluate', true),
                ],
            );
            $this->syncTokens($request, $result);
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service unavailable.')->withInput();
        }

        if (($result['status'] ?? 500) >= 400) {
            return back()
                ->with('error', $result['body']['message'] ?? 'Unable to save answer key.')
                ->withInput();
        }

        return redirect()
            ->route('admin.results.answer-key', ['exam' => $exam])
            ->with('success', $result['body']['message'] ?? 'Answer key saved.');
    }

    public function reEvaluate(Request $request, int $exam)
    {
        try {
            $result = $this->exams->adminReEvaluateExam(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $exam,
            );
            $this->syncTokens($request, $result);
        } catch (ExamServiceException $e) {
            return back()->with('error', 'Exam service unavailable.');
        }

        if (($result['status'] ?? 500) >= 400) {
            return back()->with('error', $result['body']['message'] ?? 'Re-evaluate failed.');
        }

        return back()->with('success', $result['body']['message'] ?? 'Re-evaluated.');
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
