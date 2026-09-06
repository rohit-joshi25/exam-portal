<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\ExamSlot;
use App\Models\ExamSlotStudent;
use App\Models\User;
use App\Services\ExamAutoEvaluationService;
use App\Services\ExamAnswerDraftService;
use App\Services\ExamQuestionSetService;
use App\Services\PaperSectionService;
use App\Support\ExamPayloadCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class StudentExamController extends Controller
{
    public function __construct(
        private readonly ExamQuestionSetService $sets,
        private readonly ExamAutoEvaluationService $evaluator,
        private readonly ExamAnswerDraftService $answerDrafts,
        private readonly PaperSectionService $paperSections,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');
        $now = now();

        $registeredOlympiadIds = ExamRegistration::query()
            ->where('user_id', $student->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->pluck('exam_id');

        $query = Exam::query()
            ->where('school_id', $student->school_id)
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
            ->latest();

        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $exams = $query->paginate($perPage);

        $finishedStatuses = ['submitted', 'evaluated', 'approved', 'rejected', 'expired', 'terminated'];

        $attemptedExamIds = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereIn('status', $finishedStatuses)
            ->pluck('exam_id')
            ->unique()
            ->values()
            ->all();

        $inProgressExamIds = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->where('status', 'in_progress')
            ->pluck('exam_id')
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => $exams->items(),
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
                'attempted_exam_ids' => $attemptedExamIds,
                'in_progress_exam_ids' => $inProgressExamIds,
            ],
        ]);
    }

    public function mock(Request $request): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');

        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $exams = Exam::query()
            ->where('school_id', $student->school_id)
            ->where('exam_type', 'mock')
            ->where('status', 'published')
            ->where('class', $student->grade)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $exams->items(),
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function start(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');
        $now = now();

        if ((int) $exam->school_id !== (int) $student->school_id || $exam->status !== 'published') {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        $exam->loadMissing('schedule');

        if ($exam->isOlympiad()) {
            $isRegistered = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $student->id)
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                ->exists();

            if (! $isRegistered) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must complete olympiad registration before starting this exam.',
                ], 422);
            }
        } elseif ($exam->class !== $student->grade) {
            return response()->json([
                'success' => false,
                'message' => 'This exam is not available for your class.',
            ], 403);
        }

        if ($exam->exam_type !== 'mock') {
            if (! $exam->schedule || ! $now->between($exam->schedule->start_at, $exam->schedule->end_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This exam is not currently live.',
                ], 422);
            }
        }

        $slotGate = $this->enforceSlotAccessWindow($exam, $student, $now);
        if ($slotGate !== null) {
            return $slotGate;
        }

        $attempt = ExamAttempt::query()->firstOrNew([
            'user_id' => $student->id,
            'exam_id' => $exam->id,
        ]);

        if ($exam->exam_type === 'mock' && $attempt->exists) {
            $baseExpiresAt = $attempt->expires_at ?? $attempt->started_at?->copy()->addMinutes($exam->duration_minutes);
            $expiresAt = $baseExpiresAt?->copy()->addSeconds($attempt->extra_time_seconds ?? 0);

            if ($attempt->submitted_at || $attempt->status !== 'in_progress' || ($expiresAt && $now->greaterThan($expiresAt))) {
                $attempt->delete();
                $attempt = new ExamAttempt([
                    'user_id' => $student->id,
                    'exam_id' => $exam->id,
                ]);
            }
        }

        if (! $attempt->exists) {
            $attempt->school_id = $student->school_id;
            $attempt->started_at = $now;
            $attempt->status = 'in_progress';
            $durationMinutes = $this->paperSections->hasSections($exam)
                ? max(1, $this->paperSections->totalDurationMinutes($exam->paper_sections))
                : (int) $exam->duration_minutes;
            $attempt->expires_at = $now->copy()->addMinutes($durationMinutes);
            $attempt->ip_address = $request->ip();
            $attempt->save();
        }

        if ($exam->exam_type !== 'mock' && $attempt->submitted_at) {
            return response()->json([
                'success' => false,
                'message' => 'You have already submitted this exam.',
            ], 422);
        }

        $baseExpiresAt = $attempt->expires_at ?? $attempt->started_at->copy()->addMinutes($exam->duration_minutes);
        $expiresAt = $baseExpiresAt->copy()->addSeconds($attempt->extra_time_seconds ?? 0);

        if ($now->greaterThan($expiresAt)) {
            $attempt->update([
                'submitted_at' => $now,
                'status' => 'expired',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Exam time has expired.',
            ], 422);
        }

        $sessionToken = Str::random(64);
        $attempt->session_token = $sessionToken;
        $attempt->last_activity_at = $now;
        $attempt->save();

        $savedOrder = $attempt->question_order;
        if (empty($savedOrder)) {
            $questionIds = $this->sets->resolveQuestionIdsForAttempt($exam, $attempt);
            if ($this->paperSections->hasSections($exam)) {
                $questionIds = $this->paperSections->orderQuestionIds(
                    $exam,
                    $questionIds,
                    $this->sets->shouldShuffleQuestionOrder($exam),
                );
            } elseif ($this->sets->shouldShuffleQuestionOrder($exam)) {
                $questionIds = collect($questionIds)->shuffle()->values()->all();
            }
            $attempt->question_order = json_encode($questionIds);
            $attempt->save();
            $finalQuestionIds = $questionIds;
        } else {
            $finalQuestionIds = is_string($savedOrder) ? (json_decode($savedOrder, true) ?? []) : $savedOrder;
        }

        $sectionState = $this->paperSections->syncState($exam, $attempt, $now);
        $sectionPayload = $this->paperSections->hasSections($exam)
            ? $this->paperSections->payload($exam, $sectionState, $now)
            : [];

        $cachedQuestions = collect(ExamPayloadCache::getOrWarm($exam))->keyBy('id');
        $questionsData = collect(is_array($finalQuestionIds) ? $finalQuestionIds : [])
            ->map(fn ($questionId) => $cachedQuestions->get((int) $questionId))
            ->filter()
            ->map(function ($question) use ($exam) {
                if ($exam->exam_type !== 'mock') {
                    unset($question['correct_option']);
                }
                $question['section_id'] = $this->paperSections->sectionIdForQuestion($exam, (int) ($question['id'] ?? 0));

                return $question;
            })
            ->values()
            ->all();

        $remainingSeconds = $sectionPayload['remaining_seconds']
            ?? (int) $now->diffInSeconds($expiresAt, false);

        return response()->json([
            'success' => true,
            'session_token' => $sessionToken,
            'remaining_seconds' => max(0, $remainingSeconds),
            'questions' => $questionsData,
            'paper_sections' => $sectionPayload['paper_sections'] ?? [],
            'current_section_id' => $sectionPayload['current_section_id'] ?? null,
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at,
                'expires_at' => $attempt->expires_at,
                'assigned_set_code' => $attempt->assigned_set_code,
                'extra_time_seconds' => (int) ($attempt->extra_time_seconds ?? 0),
            ],
        ]);
    }

    public function heartbeat(Request $request, Exam $exam): JsonResponse
    {
        /** @var ExamAttempt $attempt */
        $attempt = $request->attributes->get('exam_attempt')
            ?? ExamAttempt::query()
                ->where('user_id', $request->attributes->get('auth_user')->id)
                ->where('exam_id', $exam->id)
                ->firstOrFail();

        $now = now();
        $redisKey = 'exam_attempt:'.$attempt->id.':heartbeat';

        // Hot path: Redis presence — do not write MySQL every tick.
        try {
            Redis::setex($redisKey, 120, $now->toIso8601String());
        } catch (\Throwable) {
            Cache::put($redisKey, $now->toIso8601String(), 120);
        }

        $syncSeconds = (int) config('exam.heartbeat_db_sync_seconds', 60);
        if ($syncSeconds > 0) {
            $lastDb = $attempt->last_activity_at;
            if ($lastDb === null || $lastDb->diffInSeconds($now) >= $syncSeconds) {
                $attempt->update(['last_activity_at' => $now]);
            }
        }

        if (in_array($attempt->status, ['submitted', 'evaluated', 'expired', 'terminated', 'approved', 'rejected'], true)) {
            return response()->json([
                'success' => true,
                'status' => $attempt->status,
                'reason' => $attempt->terminated_reason,
            ]);
        }

        $expiresAt = $attempt->expires_at->copy()->addSeconds((int) ($attempt->extra_time_seconds ?? 0));
        $remaining = $now->diffInSeconds($expiresAt, false);
        $sectionState = $this->paperSections->syncState($exam, $attempt, $now);
        $sectionPayload = $this->paperSections->hasSections($exam)
            ? $this->paperSections->payload($exam, $sectionState, $now)
            : [];
        if ($sectionPayload !== []) {
            $remaining = (int) ($sectionPayload['remaining_seconds'] ?? 0);
            if ($sectionPayload['all_sections_locked'] ?? false) {
                $remaining = 0;
            }
        }

        return response()->json([
            'success' => true,
            'status' => 'ok',
            'remaining_seconds' => max(0, $remaining),
            'paper_sections' => $sectionPayload['paper_sections'] ?? [],
            'current_section_id' => $sectionPayload['current_section_id'] ?? null,
            'all_sections_locked' => $sectionPayload['all_sections_locked'] ?? false,
        ]);
    }

    public function saveAnswers(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'session_token' => ['required', 'string'],
            'answers' => ['nullable'],
        ]);

        if ($exam->exam_type === 'mock') {
            return response()->json([
                'success' => true,
                'message' => 'Mock exams do not persist draft answers.',
                'saved_count' => 0,
            ]);
        }

        /** @var ExamAttempt $attempt */
        $attempt = $request->attributes->get('exam_attempt')
            ?? ExamAttempt::query()
                ->where('user_id', $request->attributes->get('auth_user')->id)
                ->where('exam_id', $exam->id)
                ->first();

        if (! $attempt || $attempt->status !== 'in_progress' || $attempt->submitted_at) {
            return response()->json(['success' => false, 'message' => 'Attempt not in progress.'], 422);
        }

        $answers = $validated['answers'] ?? [];
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        if (! is_array($answers)) {
            $answers = [];
        }

        if ($this->paperSections->hasSections($exam)) {
            $state = $this->paperSections->syncState($exam, $attempt, now());
            $answers = collect($answers)
                ->reject(fn ($value, $questionId) => $this->paperSections->isQuestionLocked($exam, $state, (int) $questionId))
                ->all();
        }

        $savedCount = $this->answerDrafts->saveDraft($attempt, $answers);

        return response()->json([
            'success' => true,
            'message' => 'Answers saved.',
            'saved_count' => $savedCount,
        ]);
    }

    public function submit(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'session_token' => ['required', 'string'],
            'answers' => ['nullable'],
        ]);

        /** @var ExamAttempt $attempt */
        $attempt = $request->attributes->get('exam_attempt')
            ?? ExamAttempt::query()
                ->where('user_id', $request->attributes->get('auth_user')->id)
                ->where('exam_id', $exam->id)
                ->first();

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        // Idempotent: re-submit after success returns the same evaluated attempt.
        if ($attempt->submitted_at) {
            return response()->json([
                'success' => true,
                'message' => 'Exam already submitted.',
                'idempotent' => true,
                'attempt' => $this->attemptPayload($attempt),
            ]);
        }

        $now = now();
        $allowedEndTime = ($attempt->expires_at ?? $attempt->started_at->copy()->addMinutes($exam->duration_minutes))
            ->copy()
            ->addSeconds((int) ($attempt->extra_time_seconds ?? 0))
            ->addSeconds(120);

        if ($now->greaterThan($allowedEndTime)) {
            $attempt->update([
                'submitted_at' => $now,
                'status' => 'expired',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Time exceeded.',
                'attempt' => $attempt->fresh(),
            ], 422);
        }

        $answers = $validated['answers'] ?? [];
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        if (! is_array($answers)) {
            $answers = [];
        }

        $answers = $this->answerDrafts->mergeForSubmit($attempt, $answers);

        $attempt = $this->evaluator->evaluate($attempt, $answers);

        return response()->json([
            'success' => true,
            'message' => 'Exam submitted successfully.',
            'attempt' => $this->attemptPayload($attempt),
        ]);
    }

    /**
     * When slots exist and slot_access_mode is soft/strict, constrain start to the assigned slot window.
     */
    private function enforceSlotAccessWindow(Exam $exam, User $student, $now): ?JsonResponse
    {
        $mode = strtolower(trim((string) ($exam->slot_access_mode ?? 'admin_only')));
        if (! in_array($mode, ['soft', 'strict'], true)) {
            return null;
        }

        $hasSlots = ExamSlot::query()
            ->where('exam_id', $exam->id)
            ->where('is_active', true)
            ->exists();

        if (! $hasSlots) {
            return null;
        }

        $slot = null;
        if ($exam->isOlympiad()) {
            $registration = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $student->id)
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                ->first();

            if ($registration?->exam_slot_id) {
                $slot = ExamSlot::query()
                    ->where('exam_id', $exam->id)
                    ->whereKey((int) $registration->exam_slot_id)
                    ->first();
            }
        } else {
            $assignment = ExamSlotStudent::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $student->id)
                ->first();

            if ($assignment?->exam_slot_id) {
                $slot = ExamSlot::query()
                    ->where('exam_id', $exam->id)
                    ->whereKey((int) $assignment->exam_slot_id)
                    ->first();
            }
        }

        if (! $slot) {
            if ($mode === 'strict') {
                return response()->json([
                    'success' => false,
                    'message' => 'No exam slot assigned. Contact your school admin.',
                ], 422);
            }

            return null;
        }

        if (! $slot->start_at || ! $slot->end_at) {
            return null;
        }

        if (! $now->between($slot->start_at, $slot->end_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Your exam slot is not currently open.',
                'slot' => [
                    'id' => $slot->id,
                    'name' => $slot->name,
                    'start_at' => $slot->start_at,
                    'end_at' => $slot->end_at,
                ],
            ], 422);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function attemptPayload(ExamAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'status' => $attempt->status,
            'score' => $attempt->score,
            'total_correct' => $attempt->total_correct,
            'total_questions' => $attempt->total_questions,
            'submitted_at' => $attempt->submitted_at,
            'approval_status' => $attempt->approval_status,
        ];
    }
}
