<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\ExamServiceException;
use App\Exceptions\ProctoringServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\ExamViolation;
use App\Services\Exam\ExamServiceClient;
use App\Services\Proctoring\ProctoringServiceClient;
use App\Services\Student\StudentServiceClient;
use App\Services\ExamAutoEvaluationService;
use App\Services\ExamQuestionSetService;
use App\Services\ExamViolationLimitService;
use App\Services\ExamViolationSnapshotService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Setting;
use App\Jobs\SendExamViolationNotifications;
use App\Support\ExamPayloadCache;
use Illuminate\Pagination\LengthAwarePaginator;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
        private readonly ProctoringServiceClient $proctoring,
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        $exams = $this->fetchStudentExamsFromMicro(
            $request,
            fn () => $this->exams->studentListExams(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                array_filter([
                    'page' => $request->query('page'),
                    'per_page' => 10,
                ], fn ($value) => $value !== null && $value !== ''),
            ),
        );

        if ($exams !== null) {
            return view('student.exams.index', [
                'exams' => $exams['paginator'],
                'attemptedExamIds' => $exams['attempted_exam_ids'],
            ]);
        }

        $student = Auth::user();
        $now = now();

        $registeredOlympiadIds = ExamRegistration::where('user_id', $student->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->pluck('exam_id');

        $exams = Exam::where('school_id', $student->school_id)
            ->where('status', 'published')
            ->where('exam_type', '!=', 'mock')
            ->where(function ($query) use ($student, $registeredOlympiadIds, $now) {
                $query->where(function ($schoolQuery) use ($student, $now) {
                    $schoolQuery->where(function ($modeQuery) {
                        $modeQuery->where('exam_mode', '!=', 'olympiad')
                            ->orWhereNull('exam_mode');
                    })
                        ->where('class', $student->grade)
                        ->where(function ($scheduleQuery) use ($now) {
                            $scheduleQuery->whereHas('schedule', function ($q) use ($now) {
                                $q->where('end_at', '>', $now);
                            })->orWhereDoesntHave('schedule');
                        });
                })->orWhereIn('id', $registeredOlympiadIds);
            })
            ->with('schedule')
            ->latest()
            ->paginate(10);

        $attemptedExamIds = ExamAttempt::where('user_id', $student->id)
            ->pluck('exam_id')
            ->toArray();

        return view('student.exams.index', compact('exams', 'attemptedExamIds'));
    }

    public function mock(Request $request)
    {
        $paginator = $this->fetchStudentExamsFromMicro(
            $request,
            fn () => $this->exams->studentListMockExams(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                array_filter([
                    'page' => $request->query('page'),
                    'per_page' => 10,
                ], fn ($value) => $value !== null && $value !== ''),
            ),
        );

        if ($paginator !== null) {
            return view('student.exams.mock', ['exams' => $paginator['paginator']]);
        }

        $student = Auth::user();

        $exams = Exam::where('school_id', $student->school_id)
            ->where('exam_type', 'mock')
            ->where('status', 'published')
            ->where('class', $student->grade)
            ->latest()
            ->paginate(10);

        return view('student.exams.mock', compact('exams'));
    }

    public function history(Request $request)
    {
        try {
            $result = $this->students->examHistory(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                ['page' => $request->query('page'), 'per_page' => 10],
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                $meta = $body['meta'] ?? [];
                $items = collect($body['data'] ?? [])->map(fn (array $row) => exam_from_micro_row($row));
                $exams = new LengthAwarePaginator(
                    $items,
                    (int) ($meta['total'] ?? $items->count()),
                    (int) ($meta['per_page'] ?? 10),
                    (int) ($meta['current_page'] ?? 1),
                    ['path' => $request->url(), 'query' => $request->query()],
                );

                return view('student.exams.history', compact('exams'));
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for exam history', ['message' => $e->getMessage()]);
        }

        $student = Auth::user();
        $now = now();

        $exams = Exam::where('school_id', $student->school_id)
            ->where('class', $student->grade)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) use ($now) {
                $q->where('end_at', '<=', $now);
            })
            ->with('schedule')
            ->latest()
            ->paginate(10);

        return view('student.exams.history', compact('exams'));
    }

    public function live(Request $request, $id)
    {
        $student = Auth::user();
        $now = now();

        $exam = Exam::where('school_id', $student->school_id)
            ->where('id', $id)
            ->where('status', 'published')
            ->with(['schedule'])
            ->firstOrFail();

        if ($exam->isOlympiad()) {
            $isRegistered = ExamRegistration::where('exam_id', $exam->id)
                ->where('user_id', $student->id)
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                ->exists();

            if (!$isRegistered) {
                return redirect()->route('student.exams.index')
                    ->with('error', 'You must complete olympiad registration before starting this exam.');
            }
        } elseif ($exam->class !== $student->grade) {
            abort(403, 'This exam is not available for your class.');
        }

        $school = School::find($student->school_id);
        [$instructionItems, $instructionSource] = $this->resolveLiveExamInstructions($exam, $school);

        if ($exam->exam_type !== 'mock' && !$request->boolean('begin')) {
            return view('student.exams.live', [
                'exam' => $exam,
                'instructionItems' => $instructionItems,
                'instructionSource' => $instructionSource,
                'preExamMode' => true,
                'questionsData' => [],
                'remainingSeconds' => 0,
                'sessionToken' => '',
            ]);
        }

        try {
            $result = $this->exams->studentStartExam(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $exam->id,
            );
        } catch (ExamServiceException $e) {
            return redirect()->route('student.exams.index')
                ->with('error', 'Exam service is temporarily unavailable. Please try again later.');
        }

        $this->syncStudentRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return redirect()->route('student.exams.index')
                ->with('error', $result['body']['message'] ?? 'Unable to start exam.');
        }

        $body = $result['body'];
        $questionsData = collect($body['questions'] ?? []);
        $remainingSeconds = (int) ($body['remaining_seconds'] ?? 0);
        $sessionToken = (string) ($body['session_token'] ?? '');
        $attemptPayload = $body['attempt'] ?? [];

        if ($exam->exam_type === 'mock') {
            return view('student.exams.live_mock', compact('exam', 'questionsData', 'remainingSeconds', 'sessionToken'));
        }

        $attempt = ExamAttempt::find((int) ($attemptPayload['id'] ?? 0));
        $maxViolations = app(ExamViolationLimitService::class)->resolveForSchool($school);

        return view('student.exams.live', [
            'exam' => $exam,
            'attempt' => $attempt,
            'questionsData' => $questionsData,
            'remainingSeconds' => $remainingSeconds,
            'sessionToken' => $sessionToken,
            'instructionItems' => $instructionItems,
            'instructionSource' => $instructionSource,
            'preExamMode' => false,
            'maxViolations' => $maxViolations,
            'assignedSetCode' => $attemptPayload['assigned_set_code'] ?? null,
        ]);
    }

    private function resolveLiveExamInstructions(Exam $exam, ?School $school): array
    {
        $examInstructions = $this->normalizeInstructionItems($exam->instructions);

        if (!empty($examInstructions)) {
            return [$examInstructions, 'exam'];
        }

        $schoolRules = $this->decodeJsonPayload($school?->exam_rules);
        $schoolInstructions = $this->normalizeInstructionItems(
            is_array($schoolRules) ? data_get($schoolRules, 'default_instructions') : $schoolRules
        );

        if (!empty($schoolInstructions)) {
            return [$schoolInstructions, 'school'];
        }

        $globalRules = $this->decodeJsonPayload(
            Setting::query()->where('key', 'default_exam_rules')->value('value')
        );
        $globalInstructions = $this->normalizeInstructionItems(
            is_array($globalRules) ? data_get($globalRules, 'default_instructions') : $globalRules
        );

        if (!empty($globalInstructions)) {
            return [$globalInstructions, 'global'];
        }

        return [[], 'none'];
    }

    private function decodeJsonPayload($value)
    {
        while (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }

            $value = $decoded;
        }

        return $value;
    }

    private function normalizeInstructionItems($instructions): array
    {
        if (empty($instructions)) {
            return [];
        }

        $instructions = $this->decodeJsonPayload($instructions);

        if (is_string($instructions)) {
            $instructions = preg_split("/\r\n|\n|\r/", $instructions) ?: [];
        }

        if (!is_array($instructions)) {
            return [];
        }

        return collect($instructions)
            ->map(function ($item) {
                if (is_array($item)) {
                    $item = implode(' ', array_filter($item, fn ($value) => is_scalar($value) && trim((string) $value) !== ''));
                }

                return trim((string) $item);
            })
            ->filter()
            ->values()
            ->all();
    }
    public function submit(Request $request, $id)
    {
        $student = Auth::user();
        $exam = Exam::findOrFail($id);

        $answers = $request->input('answers', []);
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        if (!is_array($answers)) {
            $answers = [];
        }

        try {
            $result = $this->exams->studentSubmitExam(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $exam->id,
                (string) $request->input('session_token'),
                $answers,
            );
        } catch (ExamServiceException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam service is temporarily unavailable. Please try again later.',
                ], 503);
            }

            return redirect()->route('student.exams.index')
                ->with('error', 'Exam service is temporarily unavailable. Please try again later.');
        }

        $this->syncStudentRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) === 409) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $result['body']['message'] ?? 'Session expired.',
                ], 409);
            }

            return redirect()->route('student.exams.index')
                ->with('error', $result['body']['message'] ?? 'Session expired.');
        }

        if (($result['status'] ?? 500) === 422) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $result['body']['message'] ?? 'Unable to submit exam.',
                    'attempt' => $result['body']['attempt'] ?? null,
                ], 422);
            }

            return redirect()->route('student.exams.index')
                ->with('error', $result['body']['message'] ?? 'Unable to submit exam.');
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $result['body']['message'] ?? 'Unable to submit exam.',
                ], (int) ($result['status'] ?? 422));
            }

            return redirect()->route('student.exams.index')
                ->with('error', $result['body']['message'] ?? 'Unable to submit exam.');
        }

        $attempt = ExamAttempt::where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->first();

        if ($attempt) {
            app(ExamViolationSnapshotService::class)->markAttemptSnapshotsExpiry($attempt);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result['body'], 200);
        }

        return redirect()->route('student.exams.history')
            ->with('success', 'Exam submitted successfully.');
    }
    public function logViolation(Request $request, $id)
    {
        try {
            $result = $this->proctoring->studentLogViolation(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $id,
                [
                    'session_token' => $request->input('session_token'),
                    'type' => $request->input('type', 'unknown'),
                    'face_snapshot' => $request->input('face_snapshot'),
                    'screen_snapshot' => $request->input('screen_snapshot'),
                ],
            );
        } catch (ProctoringServiceException $e) {
            return $this->logViolationLocally($request, $id);
        }

        $this->syncStudentRefreshedTokens($request, $result);
        $body = $result['body'] ?? [];
        $status = (int) ($result['status'] ?? 500);

        if ($status >= 200 && $status < 300 && ! empty($body['violation_id']) && ! empty($body['attempt_id'])) {
            SendExamViolationNotifications::dispatch(
                Auth::id(),
                (int) $id,
                (int) ($body['attempt_id'] ?? 0),
                (string) $request->input('type', 'unknown')
            );
        }

        unset($body['violation_id'], $body['attempt_id']);

        return response()->json($body, $status >= 200 && $status < 300 ? 200 : $status);
    }

    private function logViolationLocally(Request $request, $id)
    {
        $student = Auth::user();
        $exam = Exam::findOrFail($id);

        $attempt = ExamAttempt::where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->first();

        if (!$attempt || $attempt->submitted_at) {
            return response()->json(['status' => 'error', 'message' => 'Invalid attempt'], 400);
        }

        if ($request->input('session_token') !== $attempt->session_token) {
            return response()->json(['status' => 'error', 'message' => 'Session conflict: Exam opened in another tab.'], 409);
        }

        $request->validate([
            'type' => 'nullable|string|max:100',
            'face_snapshot' => 'nullable|string',
            'screen_snapshot' => 'nullable|string',
        ]);

        $snapshotService = app(ExamViolationSnapshotService::class);

        ExamViolation::create([
            'attempt_id' => $attempt->id,
            'user_id' => $student->id,
            'type' => $request->input('type', 'unknown'),
            'occurred_at' => now(),
            'ip_address' => $request->ip(),
            'face_snapshot_path' => $snapshotService->storeDataUrl(
                $request->input('face_snapshot'),
                (int) $attempt->school_id,
                $attempt->id,
                'face'
            ),
            'screen_snapshot_path' => $snapshotService->storeDataUrl(
                $request->input('screen_snapshot'),
                (int) $attempt->school_id,
                $attempt->id,
                'screen'
            ),
        ]);

        SendExamViolationNotifications::dispatch(
            $student->id,
            $exam->id,
            $attempt->id,
            (string) $request->input('type', 'unknown')
        );

        $count = ExamViolation::where('attempt_id', $attempt->id)->count();
        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);

        if ($count > $maxViolations) {
            $attempt->status = 'terminated';
            $attempt->submitted_at = now();
            $attempt->terminated_reason = 'Violation limit exceeded (' . $count . ' violations)';
            $attempt->save();

            $snapshotService->markAttemptSnapshotsExpiry($attempt->fresh());

            return response()->json([
                'status' => 'terminate',
                'message' => 'Violation limit exceeded. Exam will be submitted.',
                'count' => $count,
            ]);
        }

        return response()->json([
            'status' => 'recorded',
            'count' => $count,
            'max_violations' => $maxViolations,
        ]);
    }

    public function heartbeat(Request $request, $id)
    {
        try {
            $result = $this->exams->studentHeartbeat(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $id,
                (string) $request->input('session_token'),
            );
        } catch (ExamServiceException $e) {
            return response()->json(['status' => 'error'], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);
        $status = (int) ($result['status'] ?? 500);
        $body = $result['body'] ?? [];

        if ($status === 404) {
            return response()->json(['status' => 'error'], 404);
        }

        if ($status === 409) {
            return response()->json([
                'status' => 'terminated',
                'reason' => $body['reason'] ?? 'Session conflict',
            ], 409);
        }

        return response()->json([
            'status' => $body['status'] ?? 'ok',
            'remaining_seconds' => $body['remaining_seconds'] ?? 0,
            'reason' => $body['reason'] ?? null,
        ], $status >= 200 && $status < 300 ? 200 : $status);
    }

    public function saveAnswers(Request $request, $id)
    {
        $answers = $request->input('answers', []);
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        if (! is_array($answers)) {
            $answers = [];
        }

        try {
            $result = $this->exams->studentSaveExamAnswers(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $id,
                (string) $request->input('session_token'),
                $answers,
            );
        } catch (ExamServiceException $e) {
            return response()->json(['success' => false, 'message' => 'Exam service unavailable.'], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);

        return response()->json($result['body'] ?? ['success' => false], (int) ($result['status'] ?? 500));
    }

    public function signal(Request $request, $attemptId)
    {
        try {
            $result = $this->proctoring->studentStreamSignal(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
                [
                    'stream_id' => $request->input('stream_id'),
                    'type' => $request->input('type'),
                    'payload' => $request->input('payload'),
                ],
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['status' => 'error', 'message' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);

        return response()->json($result['body'] ?? ['status' => 'error'], (int) ($result['status'] ?? 500));
    }

    public function pollSignals(Request $request, $attemptId)
    {
        try {
            $result = $this->proctoring->studentPollSignals(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json([], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);

        return response()->json($result['body'] ?? [], (int) ($result['status'] ?? 500));
    }

    public function livekitToken(Request $request, $attemptId)
    {
        try {
            $result = $this->proctoring->studentLivekitToken(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['enabled' => false, 'error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);

        return response()->json($result['body'] ?? ['enabled' => false], (int) ($result['status'] ?? 500));
    }

    public function result(Request $request, $attemptId)
    {
        try {
            $result = $this->students->result(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                if ($body['pending'] ?? false) {
                    return view('student.exams.result-pending', [
                        'status' => $body['status'] ?? 'pending',
                    ]);
                }

                $student = Auth::user();
                $school = isset($body['school']) && is_array($body['school'])
                    ? (new School)->newFromBuilder($body['school'])
                    : School::find($student->school_id);
                $allAttempts = collect($body['attempts'] ?? [])->map(function (array $row) {
                    $exam = $row['exam'] ?? null;
                    unset($row['exam']);
                    $attempt = (new ExamAttempt)->newFromBuilder($row);
                    if (is_array($exam)) {
                        $attempt->setRelation('exam', exam_from_micro_row($exam));
                    }

                    return $attempt;
                });

                return view('student.exams.result', compact('student', 'school', 'allAttempts'));
            }

            if (($result['status'] ?? 0) === 403) {
                abort(403, $result['body']['message'] ?? 'Forbidden');
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for result', ['message' => $e->getMessage()]);
        }

        $student = auth()->user();

        $firstAttempt = ExamAttempt::with('exam')
            ->where('id', $attemptId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        if ($firstAttempt->exam?->exam_type === 'mock') {
            abort(403, 'Certificates and marksheets are not issued for mock exams.');
        }

        if ($firstAttempt->approval_status !== 'approved') {
            return view('student.exams.result-pending', [
                'status' => $firstAttempt->approval_status
            ]);
        }

        $exam = $firstAttempt->exam;

        $allAttempts = ExamAttempt::with('exam')
            ->where('user_id', $student->id)
            ->whereHas('exam', function ($q) use ($exam) {
                $q->where('title', $exam->title)
                    ->where('academic_session', $exam->academic_session)
                    ->where('class', $exam->class);
            })
            ->where('approval_status', 'approved')
            ->get();

        if ($allAttempts->isEmpty()) {
            $allAttempts = collect([$firstAttempt]);
        }

        $school = School::find($student->school_id);

        return view('student.exams.result', compact(
            'student',
            'school',
            'allAttempts'
        ));
    }


    public function results(Request $request)
    {
        try {
            $result = $this->students->results(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $grouped = collect($result['body']['grouped'] ?? [])->map(function ($group) {
                    return collect($group)->map(function (array $row) {
                        $exam = $row['exam'] ?? null;
                        unset($row['exam']);
                        $attempt = (new ExamAttempt)->newFromBuilder($row);
                        if (is_array($exam)) {
                            $attempt->setRelation('exam', exam_from_micro_row($exam));
                        }

                        return $attempt;
                    });
                });

                return view('student.exams.results', compact('grouped'));
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for results list', ['message' => $e->getMessage()]);
        }

        $attempts = ExamAttempt::with('exam')
            ->where('user_id', auth()->id())
            ->whereHas('exam', function ($q) {
                $q->where('exam_type', '!=', 'mock');
            })
            ->latest()
            ->get();

        $grouped = $attempts->groupBy(function ($item) {
            return $item->exam->title . '|' . $item->exam->academic_session;
        });

        return view('student.exams.results', compact('grouped'));
    }

    public function downloadMarksheet(Request $request, $attemptId)
    {
        try {
            $result = $this->students->marksheet(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                $student = Auth::user();
                $school = isset($body['school']) && is_array($body['school'])
                    ? (new School)->newFromBuilder($body['school'])
                    : School::find($student->school_id);
                $allAttempts = collect($body['attempts'] ?? [])->map(function (array $row) {
                    $exam = $row['exam'] ?? null;
                    unset($row['exam']);
                    $attempt = (new ExamAttempt)->newFromBuilder($row);
                    if (is_array($exam)) {
                        $attempt->setRelation('exam', exam_from_micro_row($exam));
                    }

                    return $attempt;
                });

                $pdf = Pdf::loadView('student.exams.marksheet_pdf', compact(
                    'student',
                    'allAttempts',
                    'school'
                ))->setPaper('a4');

                return $pdf->download('Marksheet.pdf');
            }

            if (($result['status'] ?? 0) === 422 || ($result['status'] ?? 0) === 403) {
                return redirect()
                    ->route('student.result', $attemptId)
                    ->with('error', $result['body']['message'] ?? 'Marksheet unavailable.');
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for marksheet', ['message' => $e->getMessage()]);
        }

        $student = auth()->user();

        $firstAttempt = ExamAttempt::with('exam')
            ->where('id', $attemptId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        if ($firstAttempt->exam?->exam_type === 'mock') {
            return redirect()
                ->route('student.exams.mock')
                ->with('error', 'Marksheet download is not available for mock exams.');
        }

        if ($firstAttempt->approval_status !== 'approved') {
            return redirect()
                ->route('student.result', $firstAttempt->id)
                ->with('error', 'Marksheet is only available for approved results.');
        }

        $exam = $firstAttempt->exam;

        $allAttempts = ExamAttempt::with('exam')
            ->where('user_id', $student->id)
            ->whereHas('exam', function ($q) use ($exam) {
                $q->where('title', $exam->title)
                    ->where('academic_session', $exam->academic_session)
                    ->where('class', $exam->class);
            })
            ->where('approval_status', 'approved')
            ->get();

        if ($allAttempts->isEmpty()) {
            $allAttempts = collect([$firstAttempt]);
        }

        $school = School::find($student->school_id);

        $pdf = Pdf::loadView('student.exams.marksheet_pdf', compact(
            'student',
            'allAttempts',
            'school'
        ))->setPaper('a4');

        return $pdf->download('Marksheet.pdf');
    }

    /**
     * @param  callable():array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $callback
     * @return array{paginator:LengthAwarePaginator,attempted_exam_ids:array<int,int>}|null
     */
    private function fetchStudentExamsFromMicro(Request $request, callable $callback): ?array
    {
        try {
            $result = $callback();

            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $meta = $result['body']['meta'] ?? [];

                return [
                    'paginator' => $this->hydrateExamPaginator($request, $result['body']),
                    'attempted_exam_ids' => $meta['attempted_exam_ids'] ?? [],
                ];
            }

            Log::warning('Student exam list micro call failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (ExamServiceException $e) {
            Log::warning('Exam service unavailable for student list, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateExamPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): Exam => exam_from_micro_row($row));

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
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
