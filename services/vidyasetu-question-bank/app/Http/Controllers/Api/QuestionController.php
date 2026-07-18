<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        $base = Question::query()->where('school_id', $admin->school_id);

        return response()->json([
            'success' => true,
            'classes' => (clone $base)->select('class')->distinct()->orderBy('class')->pluck('class'),
            'subjects' => (clone $base)->select('subject')->distinct()->orderBy('subject')->pluck('subject'),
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
        $validated = $this->validateQuestion($request);

        $question = DB::transaction(function () use ($validated, $admin) {
            return Question::query()->forceCreate(array_merge(
                $this->questionAttributes($validated, $admin),
                ['created_by' => $admin->id]
            ));
        });

        return response()->json([
            'success' => true,
            'question' => $question,
        ], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $admin = $this->admin($request);
        $this->assertSchool($request, $question->school_id);
        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($validated, $question, $admin) {
            $question->forceFill($this->questionAttributes($validated, $admin))->save();
        });

        return response()->json([
            'success' => true,
            'question' => $question->fresh(),
        ]);
    }

    public function destroy(Request $request, Question $question): JsonResponse
    {
        $this->assertSchool($request, $question->school_id);
        $question->delete();

        return response()->json([
            'success' => true,
            'message' => 'Question deleted',
        ]);
    }

    public function batchByIds(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'school_id' => 'nullable|integer',
            'strip_answers' => 'nullable|boolean',
        ]);

        $query = Question::query()->whereIn('id', $validated['ids']);
        if (! empty($validated['school_id'])) {
            $query->where('school_id', $validated['school_id']);
        }

        $questions = $query->get();
        if ($request->boolean('strip_answers')) {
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
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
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
    private function validateQuestion(Request $request): array
    {
        $language = $request->input('language', Question::LANGUAGE_EN);
        $type = $request->input('type', Question::TYPE_MCQ);
        $needsOptions = in_array($type, [Question::TYPE_MCQ, Question::TYPE_TRUE_FALSE], true);

        $rules = [
            'class' => 'required|string|max:50',
            'subject' => 'required|string|max:100',
            'topic' => 'nullable|string|max:150',
            'type' => ['required', Rule::in(array_keys(Question::types()))],
            'language' => ['required', Rule::in(array_keys(Question::languages()))],
            'marks' => 'required|integer|min:1|max:100',
            'difficulty' => 'required|in:easy,medium,hard',
            'passage_id' => 'nullable|exists:passages,id',
            'explanation' => 'nullable|string|max:5000',
            'explanation_hi' => 'nullable|string|max:5000',
            'question_text' => 'nullable|string|max:10000',
            'question_text_hi' => 'nullable|string|max:10000',
        ];

        if (in_array($language, [Question::LANGUAGE_EN, Question::LANGUAGE_BILINGUAL], true)) {
            $rules['question_text'] = 'required|string|max:10000';
        }
        if (in_array($language, [Question::LANGUAGE_HI, Question::LANGUAGE_BILINGUAL], true)) {
            $rules['question_text_hi'] = 'required|string|max:10000';
        }
        if ($type === Question::TYPE_SUMMARY) {
            $rules['passage_id'] = 'required|exists:passages,id';
        }
        if ($needsOptions) {
            $rules['correct_option'] = 'required|in:A,B,C,D';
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

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function questionAttributes(array $validated, Admin $admin): array
    {
        $type = $validated['type'];
        $needsOptions = in_array($type, [Question::TYPE_MCQ, Question::TYPE_TRUE_FALSE], true);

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
            $attributes['correct_option'] = strtoupper($validated['correct_option']);
        }

        return $attributes;
    }
}
