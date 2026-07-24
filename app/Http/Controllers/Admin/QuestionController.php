<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuestionBankServiceException;
use App\Http\Controllers\Concerns\InteractsWithQuestionBankService;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Models\Passage;
use App\Models\Question;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class QuestionController extends Controller
{
    use InteractsWithQuestionBankService;

    public function __construct(
        private readonly QuestionBankServiceClient $questionBank,
    ) {}

    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        $queryParams = array_filter([
            'class' => $request->query('class'),
            'language' => $request->query('language'),
            'search' => $request->query('search'),
            'page' => $request->query('page'),
            'per_page' => 20,
        ], fn ($v) => $v !== null && $v !== '');

        $remote = $this->fetchQuestions($request, $queryParams);
        if ($remote !== null) {
            $questions = $remote['questions'];
            $classes = $remote['classes'] ?? collect();
        } else {
            $query = Question::where('school_id', $admin->school_id);

            if ($request->filled('class')) {
                $query->where('class', $request->class);
            }
            if ($request->filled('language')) {
                $query->where('language', $request->language);
            }
            if ($request->filled('search')) {
                $search = trim($request->search);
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

            $questions = $query->latest()->paginate(20)->withQueryString();
            $classes = Question::where('school_id', $admin->school_id)
                ->select('class')->distinct()->orderBy('class')->pluck('class');
        }

        return view('admin.questions.index', compact('questions', 'classes'));
    }

    public function create(Request $request)
    {
        $admin = auth('admin')->user();
        $recentIds = session()->get('recent_questions', []);

        $questions = Question::where('school_id', $admin->school_id)
            ->whereIn('id', $recentIds)
            ->latest()
            ->get();

        $total = Question::where('school_id', $admin->school_id)->count();

        return view('admin.questions.create', array_merge(
            compact('questions', 'total'),
            $this->formMeta($request, $admin)
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateQuestion($request);
        $admin = auth('admin')->user();
        $payload = $this->questionAttributes($validated, $admin);

        if ($this->questionBank->isEnabled()) {
            try {
                $result = $this->questionBank->createQuestion(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $payload,
                );
                $this->syncQuestionBankTokens($request, $result);

                if (in_array(($result['status'] ?? 0), [200, 201], true) && ($result['body']['success'] ?? false)) {
                    $questionData = $result['body']['question'] ?? [];
                    $questionId = (int) ($questionData['id'] ?? 0);

                    if ($questionId > 0) {
                        $recent = session()->get('recent_questions', []);
                        $recent[] = $questionId;
                        session()->put('recent_questions', array_unique($recent));
                    }

                    if ($request->ajax() && $request->has('save_add_more')) {
                        return response()->json([
                            'id' => $questionId,
                            'class' => $questionData['class'] ?? null,
                            'subject' => $questionData['subject'] ?? null,
                            'type' => $questionData['type'] ?? null,
                            'language' => $questionData['language'] ?? null,
                            'question_text' => $questionData['question_text'] ?? null,
                            'question_text_hi' => $questionData['question_text_hi'] ?? null,
                            'marks' => $questionData['marks'] ?? null,
                        ]);
                    }

                    return redirect()->route(
                        $request->has('save_add_more') ? 'admin.questions.create' : 'admin.questions.index'
                    )->with('success', 'Question saved successfully.');
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank unavailable for store', ['message' => $e->getMessage()]);
            }
        }

        DB::beginTransaction();
        try {
            $question = Question::forceCreate(array_merge(
                $payload,
                ['created_by' => $admin->id]
            ));
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $recent = session()->get('recent_questions', []);
        $recent[] = $question->id;
        session()->put('recent_questions', array_unique($recent));

        if ($request->ajax() && $request->has('save_add_more')) {
            return response()->json([
                'id' => $question->id,
                'class' => $question->class,
                'subject' => $question->subject,
                'type' => $question->type,
                'language' => $question->language,
                'question_text' => $question->question_text,
                'question_text_hi' => $question->question_text_hi,
                'marks' => $question->marks,
            ]);
        }

        return redirect()->route(
            $request->has('save_add_more') ? 'admin.questions.create' : 'admin.questions.index'
        )->with('success', 'Question saved successfully.');
    }

    public function bulkForm()
    {
        return view('admin.questions.bulk-upload');
    }

    public function bulkUpload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx',
        ]);

        $admin = auth('admin')->user();
        archive_bulk_upload((int) $admin->school_id, 'questions', $request->file('file'), (int) $admin->id);

        if ($this->questionBank->isEnabled()) {
            try {
                $result = $this->questionBank->importQuestions(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $request->file('file'),
                );
                $this->syncQuestionBankTokens($request, $result);

                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $imported = (int) ($result['body']['imported'] ?? 0);
                    $skipped = (int) ($result['body']['skipped'] ?? 0);

                    return redirect()
                        ->route('admin.questions.index')
                        ->with('success', "Questions imported successfully. Imported: {$imported}, Skipped: {$skipped}");
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank unavailable for import', ['message' => $e->getMessage()]);
            }
        }

        $import = new QuestionsImport($admin);
        Excel::import($import, $request->file('file'));

        return redirect()
            ->route('admin.questions.index')
            ->with(
                'success',
                "Questions imported successfully. Imported: {$import->imported}, Skipped: {$import->skipped}"
            );
    }

    public function edit(Request $request, Question $question)
    {
        $admin = auth('admin')->user();
        abort_if($question->school_id != $admin->school_id, 403);

        return view('admin.questions.edit', array_merge(
            compact('question'),
            $this->formMeta($request, $admin)
        ));
    }

    public function update(Request $request, Question $question)
    {
        $admin = auth('admin')->user();
        abort_if($question->school_id != $admin->school_id, 403);

        $validated = $this->validateQuestion($request);
        $payload = $this->questionAttributes($validated, $admin);

        $redirect = $this->tryQuestionBankMutation(
            $request,
            fn (string $token, string $refresh) => $this->questionBank->updateQuestion($token, $refresh, (int) $question->id, $payload),
            [200],
            'admin.questions.index',
            'Question updated successfully',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        DB::transaction(function () use ($payload, $question) {
            $question->forceFill($payload)->save();
        });

        return redirect()
            ->route('admin.questions.index')
            ->with('success', 'Question updated successfully');
    }

    public function destroy(Request $request, Question $question)
    {
        $admin = auth('admin')->user();
        abort_if($question->school_id != $admin->school_id, 403);

        $redirect = $this->tryQuestionBankMutation(
            $request,
            fn (string $token, string $refresh) => $this->questionBank->deleteQuestion($token, $refresh, (int) $question->id),
            [200],
            null,
            'Question deleted',
            true,
        );
        if ($redirect !== null) {
            return $redirect;
        }

        $question->delete();

        return back()->with('success', 'Question deleted');
    }

    public function downloadSample()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=questions_sample.csv',
        ];

        $columns = [
            'class', 'subject', 'topic', 'language', 'difficulty',
            'question_text', 'question_text_hi', 'marks',
            'option_a', 'option_b', 'option_c', 'option_d',
            'option_a_hi', 'option_b_hi', 'option_c_hi', 'option_d_hi',
            'correct_option',
        ];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $columns);
            fputcsv($file, [
                '8', 'Science', 'Photosynthesis', 'bilingual', 'medium',
                'What is photosynthesis?', 'प्रकाश संश्लेषण क्या है?', '2',
                'Process by which plants make food', 'Process of breathing', 'Water cycle', 'Soil erosion',
                'पौधों द्वारा भोजन बनाने की प्रक्रिया', 'श्वसन की प्रक्रिया', 'जल चक्र', 'मृदा अपरदन',
                'A',
            ]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{questions:LengthAwarePaginator,classes:\Illuminate\Support\Collection}|null
     */
    private function fetchQuestions(Request $request, array $query): ?array
    {
        if (! $this->questionBank->isEnabled()) {
            return null;
        }

        $token = (string) $request->session()->get('admin_auth_token', '');
        $refresh = (string) $request->session()->get('admin_refresh_token', '');
        if ($token === '') {
            return null;
        }

        try {
            $result = $this->questionBank->listQuestions($token, $refresh, $query);
            $this->syncQuestionBankTokens($request, $result);

            if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
                return null;
            }

            $body = $result['body'];
            $meta = $body['meta'] ?? [];
            $items = collect($body['data'] ?? [])->map(
                fn (array $row) => (new Question)->newFromBuilder($row)
            );

            $questions = new LengthAwarePaginator(
                $items,
                (int) ($meta['total'] ?? $items->count()),
                (int) ($meta['per_page'] ?? 20),
                (int) ($meta['current_page'] ?? 1),
                ['path' => $request->url(), 'query' => $request->query()],
            );

            $classes = collect();
            $metaResult = $this->questionBank->questionsMeta(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
            $this->syncQuestionBankTokens($request, $metaResult);
            if (($metaResult['status'] ?? 0) === 200 && ($metaResult['body']['success'] ?? false)) {
                $classes = collect($metaResult['body']['classes'] ?? []);
            }

            return ['questions' => $questions, 'classes' => $classes];
        } catch (QuestionBankServiceException $e) {
            Log::warning('Question bank unavailable for index', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function formMeta(Request $request, $admin): array
    {
        if ($this->questionBank->isEnabled()) {
            $token = (string) $request->session()->get('admin_auth_token', '');
            $refresh = (string) $request->session()->get('admin_refresh_token', '');
            if ($token !== '') {
                try {
                    $meta = $this->questionBank->questionsMeta($token, $refresh);
                    $this->syncQuestionBankTokens($request, $meta);
                    $passagesResult = $this->questionBank->listPassages(
                        $request->session()->get('admin_auth_token'),
                        $request->session()->get('admin_refresh_token'),
                        ['per_page' => 100],
                    );
                    $this->syncQuestionBankTokens($request, $passagesResult);

                    if (($meta['status'] ?? 0) === 200 && ($meta['body']['success'] ?? false)) {
                        $passages = collect();
                        if (($passagesResult['status'] ?? 0) === 200 && ($passagesResult['body']['success'] ?? false)) {
                            $passages = collect($passagesResult['body']['data'] ?? [])->map(
                                fn (array $row) => (new Passage)->newFromBuilder($row)
                            );
                        }

                        return [
                            'passages' => $passages,
                            'classes' => collect($meta['body']['classes'] ?? []),
                            'subjects' => collect($meta['body']['subjects'] ?? []),
                            'difficulties' => $meta['body']['difficulties'] ?? ['easy', 'medium', 'hard'],
                            'languages' => $meta['body']['languages'] ?? Question::languages(),
                            'types' => $meta['body']['types'] ?? Question::types(),
                        ];
                    }
                } catch (QuestionBankServiceException $e) {
                    Log::warning('Question bank unavailable for form meta', ['message' => $e->getMessage()]);
                }
            }
        }

        $baseQuery = Question::where('school_id', $admin->school_id);

        return [
            'passages' => Passage::where('school_id', $admin->school_id)->latest()->get(),
            'classes' => (clone $baseQuery)->select('class')->distinct()->orderBy('class')->pluck('class'),
            'subjects' => (clone $baseQuery)->select('subject')->distinct()->orderBy('subject')->pluck('subject'),
            'difficulties' => ['easy', 'medium', 'hard'],
            'languages' => Question::languages(),
            'types' => Question::types(),
        ];
    }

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

    private function questionAttributes(array $validated, $admin): array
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
