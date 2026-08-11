<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuestionBankServiceException;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Models\Passage;
use App\Models\Question;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionBankServiceClient $questionBank,
    ) {}

    public function index(Request $request)
    {
        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);

                if ($request->filled('class')) {
                    $result = $this->questionBank->listQuestions($token, $refresh, array_filter([
                        'class' => $request->query('class'),
                        'language' => $request->query('language'),
                        'search' => $request->query('search'),
                        'page' => $request->query('page'),
                        'per_page' => 20,
                    ], fn ($value) => $value !== null && $value !== ''));

                    $this->syncAdminRefreshedTokens($request, $result);

                    if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                        $questions = $this->hydrateQuestionPaginator($request, $result['body']);
                        $classes = collect($result['body']['classes'] ?? []);

                        if ($classes->isEmpty()) {
                            $meta = $this->questionBank->meta($token, $refresh);
                            $this->syncAdminRefreshedTokens($request, $meta);
                            if (($meta['status'] ?? 500) === 200) {
                                $classes = collect($meta['body']['classes'] ?? []);
                            }
                        }

                        return view('admin.questions.index', compact('questions', 'classes'));
                    }
                } else {
                    $result = $this->questionBank->meta($token, $refresh);
                    $this->syncAdminRefreshedTokens($request, $result);

                    if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                        $classes = collect($result['body']['classes'] ?? []);
                        $questions = new LengthAwarePaginator([], 0, 20);

                        return view('admin.questions.index', compact('questions', 'classes'));
                    }
                }

                Log::warning('Admin question list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for list, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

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

        $questions = $query->latest()->paginate(20);

        $classes = Question::where('school_id', $admin->school_id)
            ->select('class')
            ->distinct()
            ->orderBy('class')
            ->pluck('class');

        return view('admin.questions.index', compact('questions', 'classes'));
    }

    public function create(Request $request)
    {
        $admin = auth('admin')->user();

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $meta = $this->questionBank->meta($token, $refresh);
                $this->syncAdminRefreshedTokens($request, $meta);

                if (($meta['status'] ?? 500) === 200 && ($meta['body']['success'] ?? false)) {
                    $passagesResult = $this->questionBank->listPassages($token, $refresh, ['per_page' => 100]);
                    $this->syncAdminRefreshedTokens($request, $passagesResult);

                    $passages = collect($passagesResult['body']['data'] ?? [])
                        ->map(fn (array $row): Passage => $this->hydratePassage($row));

                    $recentIds = session()->get('recent_questions', []);
                    $questions = Question::where('school_id', $admin->school_id)
                        ->whereIn('id', $recentIds)
                        ->latest()
                        ->get();
                    $total = Question::where('school_id', $admin->school_id)->count();

                    return view('admin.questions.create', [
                        'questions' => $questions,
                        'total' => $total,
                        'passages' => $passages,
                        'classes' => collect($meta['body']['classes'] ?? []),
                        'subjects' => collect($meta['body']['subjects'] ?? []),
                        'difficulties' => collect($meta['body']['difficulties'] ?? ['easy', 'medium', 'hard']),
                        'languages' => collect($meta['body']['languages'] ?? Question::languages()),
                        'types' => collect($meta['body']['types'] ?? Question::types()),
                    ]);
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for create form, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $recentIds = session()->get('recent_questions', []);

        $questions = Question::where('school_id', $admin->school_id)
            ->whereIn('id', $recentIds)
            ->latest()
            ->get();

        $total = Question::where('school_id', $admin->school_id)->count();

        return view('admin.questions.create', array_merge(
            compact('questions', 'total'),
            $this->formMeta($admin)
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateQuestion($request);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->createQuestion($token, $refresh, $validated);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    $question = $this->hydrateQuestion($result['body']['question'] ?? []);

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

                Log::warning('Admin create question micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for create, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();

        DB::beginTransaction();

        try {
            $question = Question::forceCreate(array_merge(
                $this->questionAttributes($validated, $admin),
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

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->importQuestions($token, $refresh, $request->file('file'));
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $imported = (int) ($result['body']['imported'] ?? 0);
                    $skipped = (int) ($result['body']['skipped'] ?? 0);

                    return redirect()
                        ->route('admin.questions.index')
                        ->with('success', "Questions imported successfully. Imported: {$imported}, Skipped: {$skipped}");
                }

                Log::warning('Admin bulk import micro call failed, falling back to local import', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for bulk import, falling back to local import', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = auth('admin')->user();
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

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->showQuestion($token, $refresh, (int) $question->id);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $question = $this->hydrateQuestion($result['body']['question'] ?? []);
                    $formMeta = $this->formMetaFromMicro($request, $token, $refresh);

                    return view('admin.questions.edit', array_merge(
                        compact('question'),
                        $formMeta
                    ));
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for edit, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return view('admin.questions.edit', array_merge(
            compact('question'),
            $this->formMeta($admin)
        ));
    }

    public function update(Request $request, Question $question)
    {
        $admin = auth('admin')->user();

        abort_if($question->school_id != $admin->school_id, 403);

        $validated = $this->validateQuestion($request);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->updateQuestion($token, $refresh, (int) $question->id, $validated);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $this->throwValidationFromMicroResult($result);
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('admin.questions.index')
                        ->with('success', 'Question updated successfully');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin update question micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for update, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        DB::transaction(function () use ($validated, $question, $admin) {
            $question->forceFill($this->questionAttributes($validated, $admin))->save();
        });

        return redirect()
            ->route('admin.questions.index')
            ->with('success', 'Question updated successfully');
    }

    public function destroy(Request $request, Question $question)
    {
        $admin = auth('admin')->user();

        abort_if($question->school_id != $admin->school_id, 403);

        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->deleteQuestion($token, $refresh, (int) $question->id);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Question deleted');
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }

                Log::warning('Admin delete question micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for delete, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $question->delete();

        return back()->with('success', 'Question deleted');
    }

    public function downloadSample(Request $request)
    {
        if ($this->questionBank->isEnabled()) {
            try {
                [$token, $refresh] = $this->adminTokens($request);
                $result = $this->questionBank->importSample($token, $refresh);
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200) {
                    $headers = collect($result['headers'] ?? [])
                        ->only(['Content-Type', 'Content-Disposition'])
                        ->mapWithKeys(fn ($value, $key) => [$key => is_array($value) ? ($value[0] ?? '') : $value])
                        ->all();

                    return response($result['body'], 200, $headers);
                }
            } catch (QuestionBankServiceException $e) {
                Log::warning('Question bank service unavailable for import sample, falling back to local CSV', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=questions_sample.csv',
        ];

        $columns = [
            'class',
            'subject',
            'topic',
            'language',
            'difficulty',
            'question_text',
            'question_text_hi',
            'marks',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'option_a_hi',
            'option_b_hi',
            'option_c_hi',
            'option_d_hi',
            'correct_option',
        ];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $columns);
            fputcsv($file, [
                '8',
                'Science',
                'Photosynthesis',
                'bilingual',
                'medium',
                'What is photosynthesis?',
                'प्रकाश संश्लेषण क्या है?',
                '2',
                'Process by which plants make food',
                'Process of breathing',
                'Water cycle',
                'Soil erosion',
                'पौधों द्वारा भोजन बनाने की प्रक्रिया',
                'श्वसन की प्रक्रिया',
                'जल चक्र',
                'मृदा अपरदन',
                'A',
            ]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * @return array{passages:\Illuminate\Support\Collection,classes:\Illuminate\Support\Collection,subjects:\Illuminate\Support\Collection,difficulties:\Illuminate\Support\Collection,languages:\Illuminate\Support\Collection,types:\Illuminate\Support\Collection}
     */
    private function formMetaFromMicro(Request $request, string $token, string $refresh): array
    {
        $meta = $this->questionBank->meta($token, $refresh);
        $this->syncAdminRefreshedTokens($request, $meta);

        $passagesResult = $this->questionBank->listPassages($token, $refresh, ['per_page' => 100]);
        $this->syncAdminRefreshedTokens($request, $passagesResult);

        return [
            'passages' => collect($passagesResult['body']['data'] ?? [])
                ->map(fn (array $row): Passage => $this->hydratePassage($row)),
            'classes' => collect($meta['body']['classes'] ?? []),
            'subjects' => collect($meta['body']['subjects'] ?? []),
            'difficulties' => collect($meta['body']['difficulties'] ?? ['easy', 'medium', 'hard']),
            'languages' => collect($meta['body']['languages'] ?? Question::languages()),
            'types' => collect($meta['body']['types'] ?? Question::types()),
        ];
    }

    private function formMeta($admin): array
    {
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
                    $rules['option_' . $option] = 'required|string|max:2000';
                }

                if (in_array($language, [Question::LANGUAGE_HI, Question::LANGUAGE_BILINGUAL], true)) {
                    $rules['option_' . $option . '_hi'] = 'required|string|max:2000';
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
                    $attributes['option_' . $option] = $validated['option_' . $option] ?? null;
                    $attributes['option_' . $option . '_hi'] = $validated['option_' . $option . '_hi'] ?? null;
                }
            }

            $attributes['correct_option'] = strtoupper($validated['correct_option']);
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateQuestionPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): Question => $this->hydrateQuestion($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 20),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateQuestion(array $row): Question
    {
        $question = new Question;
        $question->forceFill($row);
        $question->exists = isset($row['id']);

        return $question;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydratePassage(array $row): Passage
    {
        $passage = new Passage;
        $passage->forceFill($row);
        $passage->exists = isset($row['id']);

        return $passage;
    }

    /**
     * @return array{0:?string,1:?string}
     */
    private function adminTokens(Request $request): array
    {
        return [
            $request->session()->get('admin_auth_token'),
            $request->session()->get('admin_refresh_token'),
        ];
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'question_text' => $result['body']['message'] ?? 'Validation failed.',
        ]);
    }
}
