<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\ExamServiceException;
use App\Exceptions\ProctoringServiceException;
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
use App\Services\ExamAutoEvaluationService;
use App\Services\ExamQuestionSetService;
use App\Services\ExamViolationLimitService;
use App\Services\ExamViolationSnapshotService;
use App\Services\LiveExamFrameService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Setting;
use App\Jobs\SendExamViolationNotifications;
use App\Support\ExamPayloadCache;
use App\Support\MobileExamAccess;
use Illuminate\Pagination\LengthAwarePaginator;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
        private readonly ProctoringServiceClient $proctoring,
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
                'inProgressExamIds' => $exams['in_progress_exam_ids'] ?? [],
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

        $finishedStatuses = ['submitted', 'evaluated', 'approved', 'rejected', 'expired', 'terminated'];
        $attemptedExamIds = ExamAttempt::where('user_id', $student->id)
            ->whereIn('status', $finishedStatuses)
            ->pluck('exam_id')
            ->toArray();
        $inProgressExamIds = ExamAttempt::where('user_id', $student->id)
            ->where('status', 'in_progress')
            ->pluck('exam_id')
            ->toArray();

        return view('student.exams.index', compact('exams', 'attemptedExamIds', 'inProgressExamIds'));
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

    public function history()
    {
        $student = Auth::user();
        $now = now();

        // Past windows: published or closed with ended schedule, OR any exam this
        // student already attempted (covers closed olympiads / class mismatches).
        $exams = Exam::where('school_id', $student->school_id)
            ->where('exam_type', '!=', 'mock')
            ->where(function ($query) use ($student, $now) {
                $query->where(function ($past) use ($student, $now) {
                    $past->whereIn('status', ['published', 'closed'])
                        ->where(function ($modeQuery) {
                            $modeQuery->where('exam_mode', '!=', 'olympiad')
                                ->orWhereNull('exam_mode');
                        })
                        ->where('class', $student->grade)
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('end_at', '<=', $now);
                        });
                })->orWhereHas('attempts', function ($q) use ($student) {
                    $q->where('user_id', $student->id);
                });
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
        $allowMobileExam = MobileExamAccess::isAllowed($school, $exam);
        $isMobileOrTablet = MobileExamAccess::isMobileOrTablet($request);

        $existingAttempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->first();

        if ($exam->exam_type !== 'mock' && $this->attemptBlocksStart($existingAttempt)) {
            return $this->liveStartFailure(
                $exam,
                $instructionItems,
                $instructionSource,
                $this->blockedStartMessage($existingAttempt),
                $existingAttempt,
                $allowMobileExam,
            );
        }

        if ($isMobileOrTablet && ! $allowMobileExam) {
            return $this->liveStartFailure(
                $exam,
                $instructionItems,
                $instructionSource,
                MobileExamAccess::blockMessage(),
                $existingAttempt,
                $allowMobileExam,
            );
        }

        if ($exam->exam_type !== 'mock' && !$request->boolean('begin')) {
            return view('student.exams.live', [
                'exam' => $exam,
                'instructionItems' => $instructionItems,
                'instructionSource' => $instructionSource,
                'preExamMode' => true,
                'canStart' => true,
                'allowMobileExam' => $allowMobileExam,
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
            Log::warning('Student exam start failed', [
                'exam_id' => $exam->id,
                'user_id' => $student->id,
                'message' => $e->getMessage(),
            ]);

            return $this->liveStartFailure(
                $exam,
                $instructionItems,
                $instructionSource,
                'Exam service is temporarily unavailable. Please try again later.',
                $existingAttempt,
                $allowMobileExam,
            );
        }

        $this->syncStudentRefreshedTokens($request, $result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            $message = (string) ($result['body']['message'] ?? 'Unable to start exam.');
            Log::warning('Student exam start rejected', [
                'exam_id' => $exam->id,
                'user_id' => $student->id,
                'status' => $result['status'] ?? null,
                'message' => $message,
            ]);

            $attempt = $existingAttempt ?? ExamAttempt::query()
                ->where('user_id', $student->id)
                ->where('exam_id', $exam->id)
                ->first();

            return $this->liveStartFailure($exam, $instructionItems, $instructionSource, $message, $attempt, $allowMobileExam);
        }

        $body = $result['body'];
        $questionsData = collect($body['questions'] ?? [])->map(function ($question) {
            if (! is_array($question)) {
                return $question;
            }
            $question['image_url'] = public_storage_url($question['image'] ?? null);
            $options = $question['options'] ?? [];
            if (is_array($options)) {
                $question['options'] = array_map(function ($option) {
                    if (! is_array($option)) {
                        return $option;
                    }
                    $option['image_url'] = public_storage_url($option['image'] ?? null);

                    return $option;
                }, $options);
            }

            return $question;
        });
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
            'allowMobileExam' => $allowMobileExam,
            'maxViolations' => $maxViolations,
            'assignedSetCode' => $attemptPayload['assigned_set_code'] ?? null,
            'paperSections' => $body['paper_sections'] ?? [],
            'currentSectionId' => $body['current_section_id'] ?? null,
        ]);
    }

    /**
     * @param  list<string>  $instructionItems
     */
    private function liveStartFailure(
        Exam $exam,
        array $instructionItems,
        string $instructionSource,
        string $message,
        ?ExamAttempt $attempt = null,
        bool $allowMobileExam = false,
    ) {
        return view('student.exams.live', [
            'exam' => $exam,
            'attempt' => $attempt,
            'instructionItems' => $instructionItems,
            'instructionSource' => $instructionSource,
            'preExamMode' => true,
            'canStart' => false,
            'allowMobileExam' => $allowMobileExam,
            'questionsData' => [],
            'remainingSeconds' => 0,
            'sessionToken' => '',
            'startError' => $message,
        ]);
    }

    private function attemptBlocksStart(?ExamAttempt $attempt): bool
    {
        if ($attempt === null) {
            return false;
        }

        if ($attempt->submitted_at) {
            return true;
        }

        return in_array($attempt->status, [
            'submitted',
            'evaluated',
            'expired',
            'terminated',
            'approved',
            'rejected',
        ], true);
    }

    private function blockedStartMessage(?ExamAttempt $attempt): string
    {
        $status = (string) ($attempt?->status ?? '');

        return match (true) {
            $status === 'expired' => 'Exam time has expired.',
            $status === 'terminated' => 'This exam attempt was terminated.',
            default => 'You have already submitted this exam.',
        };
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
            'paper_sections' => $body['paper_sections'] ?? [],
            'current_section_id' => $body['current_section_id'] ?? null,
            'all_sections_locked' => $body['all_sections_locked'] ?? false,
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

    public function liveKitToken(Request $request, $attemptId)
    {
        try {
            $result = $this->proctoring->studentLiveKitToken(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncStudentRefreshedTokens($request, $result);

        return response()->json($result['body'] ?? ['error' => 'Unable to issue LiveKit token'], (int) ($result['status'] ?? 500));
    }

    public function pushLiveFrames(Request $request, $id)
    {
        $student = Auth::user();
        $exam = Exam::findOrFail($id);
        $attempt = ExamAttempt::where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->whereNull('submitted_at')
            ->first();

        if (! $attempt) {
            return response()->json(['ok' => false], 400);
        }

        if ($request->input('session_token') && $attempt->session_token
            && $request->input('session_token') !== $attempt->session_token) {
            return response()->json(['ok' => false, 'status' => 'terminated'], 409);
        }

        $request->validate([
            'face' => 'nullable|string',
            'screen' => 'nullable|string',
        ]);

        app(LiveExamFrameService::class)->put(
            (int) $attempt->id,
            $request->input('face'),
            $request->input('screen'),
        );

        return response()->json(['ok' => true]);
    }

    public function result($attemptId)
    {
        $student = auth()->user();

        $firstAttempt = ExamAttempt::with('exam')
            ->where('id', $attemptId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        if ($firstAttempt->exam?->exam_type === 'mock') {
            abort(403, 'Certificates and marksheets are not issued for mock exams.');
        }

        // 🚨 If not approved → stop here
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

        // Fetch institution dynamically
        $school = School::find($student->school_id);
        [$student, $school] = $this->enrichAcademicReportContext($student, $school);

        return view('student.exams.result', compact(
            'student',
            'school',
            'allAttempts'
        ));
    }


    public function results()
    {
        $attempts = ExamAttempt::with('exam')
            ->where('user_id', auth()->id())
            ->whereHas('exam', function ($q) {
                $q->where('exam_type', '!=', 'mock');
            })
            ->latest()
            ->get();

        // Group by Title + Session
        $grouped = $attempts->groupBy(function ($item) {
            return $item->exam->title . '|' . $item->exam->academic_session;
        });

        return view('student.exams.results', compact('grouped'));
    }

    public function downloadMarksheet($attemptId)
    {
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
        [$student, $school] = $this->enrichAcademicReportContext($student, $school);

        $pdf = Pdf::loadView('student.exams.marksheet_pdf', compact(
            'student',
            'allAttempts',
            'school'
        ))->setPaper('a4');

        return $pdf->download('Marksheet.pdf');
    }

    /**
     * Fill report fields from roster + olympiad form_data (users has no dob/roll/father columns).
     *
     * @return array{0:\App\Models\User,1:?Institution}
     */
    private function enrichAcademicReportContext($student, ?School $school): array
    {
        $registration = ExamRegistration::query()
            ->where('user_id', $student->id)
            ->whereIn('payment_status', [
                ExamRegistration::PAYMENT_PAID,
                ExamRegistration::PAYMENT_ADMIN_PAID,
            ])
            ->latest()
            ->first();

        if (! $registration) {
            $registration = ExamRegistration::query()
                ->where(function ($q) use ($student) {
                    $q->where('user_id', $student->id);
                    if (! empty($student->email)) {
                        $q->orWhere('email', $student->email);
                    }
                })
                ->latest()
                ->first();
        }

        $form = is_array($registration?->form_data) ? $registration->form_data : [];

        if (empty($student->admission_number)) {
            $student->admission_number = $registration?->registration_no
                ?: null;
        }

        if (empty($student->phone_number) && ! empty($registration?->phone)) {
            $student->phone_number = (string) $registration->phone;
        }

        if (empty($student->address) && ! empty($form['address'])) {
            $student->address = (string) $form['address'];
        }

        if (empty($student->grade) && ! empty($registration?->grade)) {
            $student->grade = (string) $registration->grade;
        }

        // Dynamic attrs for blades (not DB columns on users)
        $student->setAttribute(
            'dob',
            $form['date_of_birth'] ?? $student->getAttribute('dob')
        );

        $parentName = isset($form['parent_name']) ? trim((string) $form['parent_name'], " \t\n\r\0\x0B,") : '';
        $relation = strtolower((string) ($form['parent_relation'] ?? ''));
        if ($relation === 'father' || $relation === '') {
            $student->setAttribute('father_name', $parentName !== '' ? $parentName : null);
        } elseif ($relation === 'mother') {
            $student->setAttribute('mother_name', $parentName !== '' ? $parentName : null);
        } else {
            $student->setAttribute('father_name', $parentName !== '' ? $parentName : null);
        }

        // No dedicated roll_no column — use admission / olympiad reg as roll display
        $roll = $student->getAttribute('roll_no');
        if ($roll === null || $roll === '') {
            $student->setAttribute(
                'roll_no',
                $student->admission_number ?: ($registration?->registration_no ?: null)
            );
        }

        if ($school) {
            if (empty($school->contact_number) || empty($school->email)) {
                $admin = \App\Models\Admin::query()
                    ->where('school_id', $school->id)
                    ->where('role', 'school_admin')
                    ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->first();
                if ($admin) {
                    if (empty($school->contact_number) && ! empty($admin->mobile)) {
                        $school->contact_number = $admin->mobile;
                    }
                    if (empty($school->email) && ! empty($admin->email)) {
                        $school->email = $admin->email;
                    }
                }
            }
        }

        return [$student, $school];
    }

    /**
     * @param  callable():array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $callback
     * @return array{paginator:LengthAwarePaginator,attempted_exam_ids:array<int,int>,in_progress_exam_ids:array<int,int>}|null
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
                    'in_progress_exam_ids' => $meta['in_progress_exam_ids'] ?? [],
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
