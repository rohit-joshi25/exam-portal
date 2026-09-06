<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\School;
use App\Services\ExamQuestionSetService;
use App\Services\PaperSectionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) {
                $q->where('end_at', '<=', now());
            })
            ->update(['status' => 'closed']);

        $query = Exam::query()
            ->with('schedule')
            ->where('school_id', $admin->school_id);

        if ($request->boolean('exclude_mocks')) {
            $query->where('exam_type', '!=', 'mock');
        }

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            $query->whereHas('monitorBlocks', function ($blockQuery) use ($admin) {
                $blockQuery->where('assignee_type', Admin::class)
                    ->where('assignee_id', $admin->id);
            });
        }

        if ($request->filled('filter')) {
            $now = now();
            switch ($request->string('filter')->toString()) {
                case 'live':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '<=', $now)
                                ->where('end_at', '>=', $now);
                        });
                    break;
                case 'upcoming':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '>', $now);
                        });
                    break;
                case 'closed':
                    $query->where('status', 'closed');
                    break;
            }
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $exams = $query->latest()->paginate($perPage);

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

    public function store(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'class' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:100'],
            'academic_session' => ['required', 'string', 'max:50'],
            'exam_type' => ['required', 'in:term,mock,final'],
            'exam_mode' => ['required', 'in:school,olympiad'],
            'registration_fee' => ['nullable', 'numeric', 'min:0'],
            'registration_opens_at' => ['exclude_unless:exam_mode,olympiad', 'nullable', 'date'],
            'registration_closes_at' => ['exclude_unless:exam_mode,olympiad', 'nullable', 'date', 'after_or_equal:registration_opens_at'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'pass_marks' => ['nullable', 'integer', 'min:0'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'negative_marking' => ['nullable', 'boolean'],
            'result_release_mode' => ['nullable', 'in:immediate,manual'],
            'disable_copy_paste' => ['nullable', 'boolean'],
            'full_screen_mode' => ['nullable', 'boolean'],
            'allow_mobile_exam' => ['nullable', 'boolean'],
            'defer_answer_key' => ['nullable', 'boolean'],
            'instructions' => ['nullable', 'array'],
        ]);

        $examMode = $validated['exam_mode'];
        $allowMobileExam = $this->resolveAllowMobileExamForSchool(
            (int) $admin->school_id,
            $request->boolean('allow_mobile_exam'),
        );

        $exam = Exam::query()->create([
            'school_id' => $admin->school_id,
            'created_by' => $admin->id,
            'title' => $validated['title'],
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'academic_session' => $validated['academic_session'],
            'exam_type' => $validated['exam_type'],
            'exam_mode' => $examMode,
            'registration_fee' => $validated['registration_fee'] ?? 0,
            'registration_enabled' => $examMode === 'olympiad',
            'registration_token' => $examMode === 'olympiad' ? (string) Str::uuid() : null,
            'registration_opens_at' => $examMode === 'olympiad' ? ($validated['registration_opens_at'] ?? null) : null,
            'registration_closes_at' => $examMode === 'olympiad' ? ($validated['registration_closes_at'] ?? null) : null,
            'duration_minutes' => $validated['duration_minutes'],
            'pass_marks' => $validated['pass_marks'] ?? null,
            'negative_marking' => $request->boolean('negative_marking'),
            'negative_marks' => $validated['negative_marks'] ?? 0,
            'shuffle_questions' => false,
            'shuffle_options' => true,
            'defer_answer_key' => $request->boolean('defer_answer_key'),
            'instructions' => json_encode(array_values(array_filter($validated['instructions'] ?? []))),
            'rules' => [
                'result_release_mode' => $validated['result_release_mode'] ?? 'immediate',
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
                'allow_mobile_exam' => $allowMobileExam,
            ],
            'status' => 'draft',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Exam created successfully.',
            'id' => $exam->id,
            'exam' => $exam,
        ], 201);
    }

    public function show(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if (! $this->adminCanAccessExam($admin, $exam)) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        $exam->load('schedule');

        return response()->json([
            'success' => true,
            'exam' => $exam,
        ]);
    }

    public function updateSchedule(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        if ($exam->status === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Closed exams cannot be rescheduled.',
            ], 422);
        }

        if ($exam->exam_type === 'mock') {
            throw ValidationException::withMessages([
                'start_at' => 'Mock exams do not require a schedule.',
            ]);
        }

        $validated = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'late_entry_allowed' => ['nullable', 'boolean'],
            'late_entry_minutes' => ['nullable', 'integer', 'min:0'],
            'max_attempts' => ['nullable', 'integer', 'min:1'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $tz = (string) config('app.timezone', 'Asia/Kolkata');
        $data = [
            'start_at' => Carbon::parse($validated['start_at'], $tz),
            'end_at' => Carbon::parse($validated['end_at'], $tz),
            'late_entry_allowed' => $request->boolean('late_entry_allowed'),
            'late_entry_minutes' => (int) ($validated['late_entry_minutes'] ?? 0),
            'max_attempts' => (int) ($validated['max_attempts'] ?? 1),
        ];

        if ($exam->schedule) {
            $exam->schedule->update($data);
        } else {
            $exam->schedule()->create($data);
        }

        $exam->refresh()->load('schedule');

        if ($request->boolean('publish_now')) {
            return $this->publishExam($exam, 'Exam scheduled and published successfully.');
        }

        $message = $exam->status === 'published'
            ? 'Exam rescheduled.'
            : 'Exam schedule saved. Publish when ready.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'exam' => $exam,
        ]);
    }

    public function publish(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        return $this->publishExam($exam, 'Exam published successfully.');
    }

    public function close(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        $exam->update(['status' => 'closed']);

        return response()->json([
            'success' => true,
            'message' => 'Exam closed successfully.',
            'exam' => $exam->fresh(),
        ]);
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        if ($exam->status === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Closed exam cannot be edited.',
            ], 422);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'academic_session' => ['required', 'string', 'max:50'],
            'exam_type' => ['required', 'in:term,mock,final'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'pass_marks' => ['nullable', 'integer', 'min:0'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'negative_marking' => ['nullable', 'boolean'],
            'result_release_mode' => ['nullable', 'in:immediate,manual'],
            'disable_copy_paste' => ['nullable', 'boolean'],
            'full_screen_mode' => ['nullable', 'boolean'],
            'allow_mobile_exam' => ['nullable', 'boolean'],
            'defer_answer_key' => ['nullable', 'boolean'],
            'instructions' => ['nullable', 'array'],
        ]);

        $existingRules = $exam->rules ?? [];
        if (is_string($existingRules)) {
            $existingRules = json_decode($existingRules, true) ?? [];
        }

        $allowMobileExam = $this->resolveAllowMobileExamForSchool(
            (int) $admin->school_id,
            $request->boolean('allow_mobile_exam'),
        );

        $exam->update([
            'title' => $validated['title'],
            'academic_session' => $validated['academic_session'],
            'exam_type' => $validated['exam_type'],
            'duration_minutes' => $validated['duration_minutes'],
            'pass_marks' => $validated['pass_marks'] ?? null,
            'negative_marking' => $request->boolean('negative_marking'),
            'negative_marks' => $validated['negative_marks'] ?? 0,
            'defer_answer_key' => $request->boolean('defer_answer_key'),
            'instructions' => json_encode(array_values(array_filter($validated['instructions'] ?? []))),
            'rules' => array_merge($existingRules, [
                'result_release_mode' => $validated['result_release_mode'] ?? 'immediate',
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
                'allow_mobile_exam' => $allowMobileExam,
            ]),
        ]);

        if ($exam->status === 'published') {
            \App\Support\ExamPayloadCache::warm($exam->fresh());
        } else {
            \App\Support\ExamPayloadCache::forget($exam->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Exam updated successfully.',
            'exam' => $exam->fresh()->load('schedule'),
        ]);
    }

    public function attachQuestions(Request $request, Exam $exam): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        $useSets = $request->boolean('use_question_sets');

        if ($useSets) {
            $validated = $request->validate([
                'question_set_count' => ['required', 'integer', 'min:2', 'max:6'],
                'question_sets' => ['required', 'array'],
                'shuffle_options' => ['nullable', 'boolean'],
                'shuffle_set_assignment' => ['nullable', 'boolean'],
                'shuffle_within_sets' => ['nullable', 'boolean'],
            ]);

            $setCount = (int) $validated['question_set_count'];
            $codes = ExamQuestionSetService::setCodesFromCount($setCount);
            $questionSets = [];
            $setTotals = [];

            foreach ($codes as $code) {
                // Preserve admin-chosen order (same question may appear in multiple sets with different order).
                $ids = collect($request->input("question_sets.{$code}", []))
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->values();

                if ($ids->isEmpty()) {
                    throw ValidationException::withMessages([
                        "question_sets.{$code}" => "Question Set {$code} must have at least one question.",
                    ]);
                }

                $validIdSet = array_flip(
                    \App\Models\Question::query()
                        ->whereIn('id', $ids)
                        ->where('school_id', $admin->school_id)
                        ->where('class', $exam->class)
                        ->where('subject', $exam->subject)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all()
                );

                $orderedIds = $ids
                    ->filter(fn (int $id) => isset($validIdSet[$id]))
                    ->values()
                    ->all();

                if (count($orderedIds) !== $ids->count()) {
                    throw ValidationException::withMessages([
                        "question_sets.{$code}" => "Some questions in Set {$code} are invalid for this exam.",
                    ]);
                }

                $questionSets[$code] = $orderedIds;
                $setTotals[$code] = (int) \App\Models\Question::query()->whereIn('id', $orderedIds)->sum('marks');
            }

            $exam->update([
                'use_question_sets' => true,
                'question_set_count' => $setCount,
                'question_sets' => $questionSets,
                'selected_questions' => null,
                'paper_sections' => null,
                'shuffle_questions' => false,
                'shuffle_options' => $request->boolean('shuffle_options'),
                'shuffle_set_assignment' => $request->boolean('shuffle_set_assignment'),
                'shuffle_within_sets' => $request->boolean('shuffle_within_sets'),
                'total_marks' => (int) max($setTotals),
            ]);
        } else {
            $request->validate([
                'questions' => ['required', 'array', 'min:1'],
                'shuffle_questions' => ['nullable', 'boolean'],
                'shuffle_options' => ['nullable', 'boolean'],
                'use_paper_sections' => ['nullable', 'boolean'],
                'paper_sections' => ['nullable', 'array'],
                'paper_sections.*.id' => ['nullable', 'string', 'max:64'],
                'paper_sections.*.name' => ['nullable', 'string', 'max:120'],
                'paper_sections.*.duration_minutes' => ['nullable', 'integer', 'min:1'],
                'paper_sections.*.question_ids' => ['nullable', 'array'],
                'paper_sections.*.question_ids.*' => ['integer'],
            ]);

            $requestedIds = collect($request->input('questions', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            $questions = \App\Models\Question::query()
                ->whereIn('id', $requestedIds)
                ->where('school_id', $admin->school_id)
                ->where('class', $exam->class)
                ->where('subject', $exam->subject)
                ->get()
                ->keyBy('id');

            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'questions' => 'Select at least one valid question.',
                ]);
            }

            $selectedIds = $requestedIds
                ->filter(fn (int $id) => $questions->has($id))
                ->values()
                ->all();

            if (count($selectedIds) !== $requestedIds->count()) {
                throw ValidationException::withMessages([
                    'questions' => 'Some selected questions are invalid for this exam.',
                ]);
            }

            $paperSections = app(PaperSectionService::class)->normalize(
                $request->input('paper_sections', []),
                $selectedIds,
                $request->boolean('use_paper_sections'),
            );

            $update = [
                'use_question_sets' => false,
                'question_set_count' => 1,
                'question_sets' => null,
                'selected_questions' => $selectedIds,
                'paper_sections' => $paperSections,
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'shuffle_options' => $request->boolean('shuffle_options'),
                'shuffle_set_assignment' => false,
                'shuffle_within_sets' => false,
                'total_marks' => (int) collect($selectedIds)->sum(fn (int $id) => (int) ($questions->get($id)->marks ?? 0)),
            ];

            $sectionDuration = app(PaperSectionService::class)->totalDurationMinutes($paperSections);
            if ($sectionDuration > 0) {
                $update['duration_minutes'] = $sectionDuration;
            }

            $exam->update($update);
        }

        \App\Support\ExamPayloadCache::forget($exam->id);

        return response()->json([
            'success' => true,
            'message' => 'Questions saved successfully.',
            'exam' => $exam->fresh()->load('schedule'),
        ]);
    }

    private function publishExam(Exam $exam, string $message): JsonResponse
    {
        $exam->refresh()->load('schedule');

        if (! $exam->hasQuestionsConfigured()) {
            throw ValidationException::withMessages([
                'questions' => 'Attach questions before publishing.',
            ]);
        }

        if ($exam->exam_type !== 'mock' && ! $exam->schedule) {
            throw ValidationException::withMessages([
                'schedule' => 'Schedule exam before publishing.',
            ]);
        }

        $exam->update([
            'status' => 'published',
            ...($exam->isOlympiad() ? [
                'registration_enabled' => true,
                'registration_token' => $exam->registration_token ?: (string) Str::uuid(),
            ] : []),
        ]);

        $fresh = $exam->fresh();
        \App\Support\ExamPayloadCache::warm($fresh);

        app(\App\Services\ExamEventEmitter::class)->examPublished(
            (int) $fresh->id,
            (int) $fresh->school_id,
            ['title' => $fresh->title, 'exam_type' => $fresh->exam_type]
        );

        return response()->json([
            'success' => true,
            'message' => $message,
            'exam' => $fresh->load('schedule'),
        ]);
    }

    private function adminCanAccessExam(Admin $admin, Exam $exam): bool
    {
        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return false;
        }

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            return $exam->monitorBlocks()
                ->where('assignee_type', Admin::class)
                ->where('assignee_id', $admin->id)
                ->exists();
        }

        return true;
    }

    /**
     * School admin may enable mobile only when Super Admin unlocked the school.
     */
    private function resolveAllowMobileExamForSchool(int $schoolId, bool $requested): bool
    {
        if (! $requested) {
            return false;
        }

        $schoolAllows = (bool) School::query()
            ->whereKey($schoolId)
            ->value('allow_mobile_exam');

        return $schoolAllows;
    }
}
