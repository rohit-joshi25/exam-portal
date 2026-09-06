<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\QbClass;
use App\Models\QbSubject;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $query = Question::query()->where('school_id', $admin->school_id);

        if ($request->filled('class')) {
            $query->where('class', $request->string('class'));
        }
        if ($request->filled('language')) {
            $query->where('language', $request->string('language'));
        }
        if ($request->filled('subject')) {
            $query->where('subject', $request->string('subject'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('class', $search);
                }
                $q->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhere('question_text', 'like', "%{$search}%")
                    ->orWhere('question_text_hi', 'like', "%{$search}%");
            });
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $questions = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $questions->items(),
            'meta' => [
                'current_page' => $questions->currentPage(),
                'last_page' => $questions->lastPage(),
                'per_page' => $questions->perPage(),
                'total' => $questions->total(),
            ],
        ]);
    }

    public function meta(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $schoolId = (int) $admin->school_id;
        $base = Question::query()->where('school_id', $schoolId);

        $catalogClasses = QbClass::query()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->pluck('name');

        $questionClasses = (clone $base)->select('class')->distinct()->orderBy('class')->pluck('class');
        $classes = $catalogClasses->merge($questionClasses)->filter()->unique()->sort()->values();

        $subjectQuery = QbSubject::query()->where('school_id', $schoolId);
        $questionSubjectQuery = clone $base;
        if ($request->filled('class')) {
            $classFilter = (string) $request->string('class');
            $subjectQuery->where('class_name', $classFilter);
            $questionSubjectQuery->where('class', $classFilter);
        }

        $catalogFolders = $subjectQuery
            ->select('name as subject')
            ->orderBy('name')
            ->get()
            ->map(fn ($row) => [
                'subject' => (string) $row->subject,
                'questions_count' => 0,
            ]);

        $questionFolders = $questionSubjectQuery
            ->select('subject', DB::raw('COUNT(*) as questions_count'))
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->groupBy('subject')
            ->orderBy('subject')
            ->get()
            ->map(fn ($row) => [
                'subject' => (string) $row->subject,
                'questions_count' => (int) $row->questions_count,
            ]);

        $folderMap = [];
        foreach ($catalogFolders as $folder) {
            $folderMap[$folder['subject']] = $folder;
        }
        foreach ($questionFolders as $folder) {
            $name = $folder['subject'];
            $folderMap[$name] = [
                'subject' => $name,
                'questions_count' => (int) ($folder['questions_count'] ?? 0),
            ];
        }
        ksort($folderMap);
        $subjectFolders = collect(array_values($folderMap));

        return response()->json([
            'success' => true,
            'classes' => $classes,
            'subjects' => $subjectFolders->pluck('subject')->values(),
            'subject_folders' => $subjectFolders,
            'subjects_by_class' => QbSubject::query()
                ->where('school_id', $schoolId)
                ->orderBy('class_name')
                ->orderBy('name')
                ->get(['class_name', 'name'])
                ->groupBy('class_name')
                ->map(fn ($rows) => $rows->pluck('name')->values())
                ->toArray(),
            'difficulties' => ['easy', 'medium', 'hard'],
            'languages' => Question::languages(),
            'types' => Question::types(),
        ]);
    }

    public function show(Request $request, Question $question): JsonResponse
    {
        $this->assertSchool($request, $question->school_id);
        if ($request->boolean('include_passage')) {
            $question->load('passage');
        }

        return response()->json([
            'success' => true,
            'question' => $question,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $validated = $this->validateQuestion($request, $admin);

        $question = DB::transaction(function () use ($validated, $admin) {
            return Question::query()->forceCreate(array_merge(
                $this->questionAttributes($validated, $admin),
                ['created_by' => $admin->id]
            ));
        });

        Log::info('question.updated', [
            'event' => 'question.updated',
            'action' => 'created',
            'question_id' => $question->id,
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'question' => $question,
        ], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $admin = $this->admin($request);
        $this->assertSchool($request, $question->school_id);
        $validated = $this->validateQuestion($request, $admin);

        DB::transaction(function () use ($validated, $question, $admin) {
            $question->forceFill($this->questionAttributes($validated, $admin))->save();
        });

        Log::info('question.updated', [
            'event' => 'question.updated',
            'action' => 'updated',
            'question_id' => $question->id,
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'question' => $question->fresh(),
        ]);
    }

    public function destroy(Request $request, Question $question): JsonResponse
    {
        $admin = $this->admin($request);
        $this->assertSchool($request, $question->school_id);

        $questionId = (int) $question->id;
        $schoolId = (int) $question->school_id;
        $question->delete();

        Log::info('question.deleted', [
            'event' => 'question.deleted',
            'question_id' => $questionId,
            'school_id' => $schoolId,
            'admin_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Question deleted',
        ]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $admin = $this->admin($request);
        $maxIds = max(1, (int) config('question_bank.batch_max_ids', 500));
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:'.$maxIds,
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deleted = Question::query()
            ->where('school_id', $admin->school_id)
            ->whereIn('id', $ids)
            ->delete();

        Log::info('question.bulk_deleted', [
            'event' => 'question.bulk_deleted',
            'school_id' => $admin->school_id,
            'admin_id' => $admin->id,
            'requested_ids' => $ids,
            'deleted_count' => $deleted,
        ]);

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
        ]);
    }

    public function preview(Request $request, Question $question): JsonResponse
    {
        $this->assertSchool($request, $question->school_id);
        $question->load('passage');

        return response()->json([
            'success' => true,
            'preview' => [
                'id' => $question->id,
                'class' => $question->class,
                'subject' => $question->subject,
                'topic' => $question->topic,
                'type' => $question->type,
                'language' => $question->language,
                'difficulty' => $question->difficulty,
                'marks' => $question->marks,
                'question_text' => $question->question_text,
                'question_text_hi' => $question->question_text_hi,
                'options' => [
                    'A' => ['en' => $question->option_a, 'hi' => $question->option_a_hi],
                    'B' => ['en' => $question->option_b, 'hi' => $question->option_b_hi],
                    'C' => ['en' => $question->option_c, 'hi' => $question->option_c_hi],
                    'D' => ['en' => $question->option_d, 'hi' => $question->option_d_hi],
                ],
                'correct_option' => $question->correct_option,
                'explanation' => $question->explanation,
                'explanation_hi' => $question->explanation_hi,
                'passage' => $question->passage,
            ],
        ]);
    }

    public function batchByIds(Request $request): JsonResponse
    {
        $maxIds = max(1, (int) config('question_bank.batch_max_ids', 500));
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:'.$maxIds,
            'ids.*' => 'integer',
            'school_id' => 'required|integer|min:1',
            // Safe default: strip answer keys unless explicitly requested (exam-engine evaluation).
            'include_answers' => 'nullable|boolean',
            'strip_answers' => 'nullable|boolean',
        ]);

        $query = Question::query()
            ->where('school_id', $validated['school_id'])
            ->whereIn('id', $validated['ids']);

        $questions = $query->get();

        $includeAnswers = $request->boolean('include_answers');
        $stripAnswers = $request->has('strip_answers')
            ? $request->boolean('strip_answers')
            : ! $includeAnswers;

        if ($stripAnswers) {
            $questions->each(function (Question $q) {
                $q->makeHidden(['correct_option', 'explanation', 'explanation_hi']);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $questions,
        ]);
    }

    public function validateIds(Request $request): JsonResponse
    {
        $maxIds = max(1, (int) config('question_bank.batch_max_ids', 500));
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:'.$maxIds,
            'ids.*' => 'integer',
            'school_id' => 'required|integer',
            'class' => 'nullable|string',
            'subject' => 'nullable|string',
        ]);

        $query = Question::query()
            ->where('school_id', $validated['school_id'])
            ->whereIn('id', $validated['ids']);

        if (! empty($validated['class'])) {
            $query->where('class', $validated['class']);
        }
        if (! empty($validated['subject'])) {
            $query->where('subject', $validated['subject']);
        }

        $found = $query->pluck('id')->all();
        $missing = array_values(array_diff($validated['ids'], $found));

        return response()->json([
            'success' => true,
            'valid_ids' => $found,
            'invalid_ids' => $missing,
        ]);
    }

    private function admin(Request $request): Admin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Admin, 403);

        return $user;
    }

    private function assertSchool(Request $request, mixed $schoolId): void
    {
        $admin = $this->admin($request);
        abort_unless((int) $schoolId === (int) $admin->school_id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuestion(Request $request, Admin $admin): array
    {
        $language = $request->input('language', Question::LANGUAGE_EN);
        $type = $request->input('type', Question::TYPE_MCQ);
        $needsOptions = in_array($type, [Question::TYPE_MCQ, Question::TYPE_MSQ, Question::TYPE_TRUE_FALSE], true);

        $rules = [
            'class' => 'required|string|max:50',
            'subject' => 'required|string|max:100',
            'topic' => 'nullable|string|max:150',
            'type' => ['required', Rule::in(array_keys(Question::types()))],
            'language' => ['required', Rule::in(array_keys(Question::languages()))],
            'marks' => 'required|integer|min:1|max:100',
            'difficulty' => 'required|in:easy,medium,hard',
            'passage_id' => [
                'nullable',
                'integer',
                Rule::exists('passages', 'id')->where(fn ($q) => $q->where('school_id', $admin->school_id)),
            ],
            'explanation' => 'nullable|string|max:5000',
            'explanation_hi' => 'nullable|string|max:5000',
            'question_text' => 'nullable|string|max:10000',
            'question_text_hi' => 'nullable|string|max:10000',
            'question_image' => 'nullable|string|max:512',
            'option_a_image' => 'nullable|string|max:512',
            'option_b_image' => 'nullable|string|max:512',
            'option_c_image' => 'nullable|string|max:512',
            'option_d_image' => 'nullable|string|max:512',
            'remove_question_image' => 'nullable|boolean',
            'remove_option_a_image' => 'nullable|boolean',
            'remove_option_b_image' => 'nullable|boolean',
            'remove_option_c_image' => 'nullable|boolean',
            'remove_option_d_image' => 'nullable|boolean',
        ];

        if (in_array($language, [Question::LANGUAGE_EN, Question::LANGUAGE_BILINGUAL], true)) {
            $rules['question_text'] = 'required|string|max:10000';
        }
        if (in_array($language, [Question::LANGUAGE_HI, Question::LANGUAGE_BILINGUAL], true)) {
            $rules['question_text_hi'] = 'required|string|max:10000';
        }
        if ($type === Question::TYPE_SUMMARY) {
            $rules['passage_id'] = [
                'required',
                'integer',
                Rule::exists('passages', 'id')->where(fn ($q) => $q->where('school_id', $admin->school_id)),
            ];
        }
        if ($needsOptions) {
            if ($type === Question::TYPE_MSQ) {
                $rules['correct_option'] = ['required', 'string', 'max:20'];
            } else {
                $rules['correct_option'] = 'required|in:A,B,C,D';
            }
            foreach (['a', 'b', 'c', 'd'] as $option) {
                if ($type === Question::TYPE_TRUE_FALSE && in_array($option, ['c', 'd'], true)) {
                    continue;
                }
                if (in_array($language, [Question::LANGUAGE_EN, Question::LANGUAGE_BILINGUAL], true)) {
                    $rules['option_'.$option] = 'required|string|max:2000';
                }
                if (in_array($language, [Question::LANGUAGE_HI, Question::LANGUAGE_BILINGUAL], true)) {
                    $rules['option_'.$option.'_hi'] = 'required|string|max:2000';
                }
            }
        }

        $validated = $request->validate($rules);

        if ($type === Question::TYPE_MSQ) {
            $normalized = Question::normalizeOptionKey($validated['correct_option'] ?? null);
            if ($normalized === null || ! str_contains($normalized, ',')) {
                throw ValidationException::withMessages([
                    'correct_option' => 'Select at least two correct options for MSQ (e.g. A,C).',
                ]);
            }
            $validated['correct_option'] = $normalized;
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function questionAttributes(array $validated, Admin $admin): array
    {
        $type = $validated['type'];
        $needsOptions = in_array($type, [Question::TYPE_MCQ, Question::TYPE_MSQ, Question::TYPE_TRUE_FALSE], true);

        $attributes = [
            'school_id' => $admin->school_id,
            'class' => $validated['class'],
            'subject' => $validated['subject'],
            'topic' => $validated['topic'] ?? null,
            'type' => $type,
            'language' => $validated['language'],
            'question_text' => $validated['question_text'] ?? null,
            'question_text_hi' => $validated['question_text_hi'] ?? null,
            'marks' => $validated['marks'],
            'difficulty' => $validated['difficulty'],
            'passage_id' => $validated['passage_id'] ?? null,
            'explanation' => $validated['explanation'] ?? null,
            'explanation_hi' => $validated['explanation_hi'] ?? null,
            'option_a' => null,
            'option_a_hi' => null,
            'option_b' => null,
            'option_b_hi' => null,
            'option_c' => null,
            'option_c_hi' => null,
            'option_d' => null,
            'option_d_hi' => null,
            'correct_option' => null,
        ];

        foreach (['question_image', 'option_a_image', 'option_b_image', 'option_c_image', 'option_d_image'] as $imageField) {
            if (array_key_exists($imageField, $validated)) {
                $attributes[$imageField] = $validated[$imageField];
            }
        }

        if ($needsOptions) {
            if ($type === Question::TYPE_TRUE_FALSE) {
                $attributes['option_a'] = $validated['option_a'] ?? 'True';
                $attributes['option_b'] = $validated['option_b'] ?? 'False';
                $attributes['option_a_hi'] = $validated['option_a_hi'] ?? 'सही';
                $attributes['option_b_hi'] = $validated['option_b_hi'] ?? 'गलत';
            } else {
                foreach (['a', 'b', 'c', 'd'] as $option) {
                    $attributes['option_'.$option] = $validated['option_'.$option] ?? null;
                    $attributes['option_'.$option.'_hi'] = $validated['option_'.$option.'_hi'] ?? null;
                }
            }
            $attributes['correct_option'] = Question::normalizeOptionKey($validated['correct_option'])
                ?? strtoupper((string) $validated['correct_option']);
        }

        return $attributes;
    }
}
