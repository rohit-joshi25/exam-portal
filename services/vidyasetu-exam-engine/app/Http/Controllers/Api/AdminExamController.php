<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Services\ExamQuestionSetService;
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
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after_or_equal:registration_opens_at'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'pass_marks' => ['nullable', 'integer', 'min:0'],
            'negative_marks' => ['nullable', 'numeric', 'min:0'],
            'negative_marking' => ['nullable', 'boolean'],
            'result_release_mode' => ['nullable', 'in:immediate,manual'],
            'disable_copy_paste' => ['nullable', 'boolean'],
            'full_screen_mode' => ['nullable', 'boolean'],
            'instructions' => ['nullable', 'array'],
        ]);

        $examMode = $validated['exam_mode'];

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
            'instructions' => json_encode(array_values(array_filter($validated['instructions'] ?? []))),
            'rules' => [
                'result_release_mode' => $validated['result_release_mode'] ?? 'immediate',
                'disable_copy_paste' => $request->boolean('disable_copy_paste'),
                'full_screen_mode' => $request->boolean('full_screen_mode'),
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

        $data = [
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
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

        return response()->json([
            'success' => true,
            'message' => 'Exam schedule saved. Publish when ready.',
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

        return response()->json([
            'success' => true,
            'message' => $message,
            'exam' => $exam->fresh()->load('schedule'),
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
}
