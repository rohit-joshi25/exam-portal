<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class QuestionController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/questions', array_filter([
                'class' => $request->query('class'),
                'subject' => $request->query('subject'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['questions']) ? 'questions' : 'data';

            return view('admin.questions.index', [
                'questions' => $this->paginateFromBody($request, $body, $key),
                'classes' => web_collect(is_array($body['classes'] ?? null) ? $body['classes'] : []),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.questions.index', [
                'questions' => $this->emptyPaginator($request, 20),
                'classes' => collect(),
            ]);
        }
    }

    public function create(Request $request): View
    {
        $meta = $this->formMeta($request);
        $recentIds = collect($request->session()->get('recent_questions', []))->filter()->values()->all();
        $questions = collect();
        $total = (int) ($meta['total'] ?? 0);

        if ($recentIds !== []) {
            try {
                $body = $this->bffGet($request, '/api/v1/questions', [
                    'ids' => implode(',', $recentIds),
                    'per_page' => max(count($recentIds), 10),
                ]);
                $rows = $body['data'] ?? $body['questions'] ?? [];
                if (is_array($rows)) {
                    $questions = web_collect($rows);
                }
            } catch (RuntimeException) {
                $questions = collect();
            }
        }

        if ($total === 0) {
            try {
                $countBody = $this->bffGet($request, '/api/v1/questions', ['per_page' => 1]);
                $total = (int) ($countBody['meta']['total'] ?? $countBody['total'] ?? $meta['total'] ?? 0);
            } catch (RuntimeException) {
                $total = 0;
            }
        }

        return view('admin.questions.create', array_merge($meta, [
            'question' => null,
            'questionModel' => null,
            'questions' => $questions,
            'total' => $total,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/questions', $request->except(['_token']));
            $id = (int) ($body['question']['id'] ?? $body['data']['id'] ?? $body['id'] ?? 0);
            if ($id > 0) {
                $recent = collect($request->session()->get('recent_questions', []))->prepend($id)->unique()->take(20)->values()->all();
                $request->session()->put('recent_questions', $recent);
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.questions.index')->with('success', 'Question created.');
    }

    public function edit(Request $request, int $question): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/questions/'.$question);
            $row = $body['data'] ?? $body['question'] ?? $body;
            $questionModel = web_object(is_array($row) ? $row : ['id' => $question]);

            return view('admin.questions.edit', array_merge($this->formMeta($request), [
                'question' => $questionModel,
                'questionModel' => $questionModel,
            ]));
        } catch (RuntimeException $e) {
            return redirect()->route('admin.questions.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $question): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/questions/'.$question, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.questions.index')->with('success', 'Question updated.');
    }

    public function destroy(Request $request, int $question): RedirectResponse
    {
        try {
            $this->bffDelete($request, '/api/v1/questions/'.$question);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.questions.index')->with('success', 'Question deleted.');
    }

    public function bulkForm(Request $request): View
    {
        return view('admin.questions.bulk-upload');
    }

    public function bulkUpload(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx'],
        ]);

        $files = [];
        if ($request->hasFile('file')) {
            $files['file'] = $request->file('file');
        }

        try {
            $this->bffPostMultipart(
                $request,
                '/api/v1/questions/import',
                $request->except(['_token', 'file']),
                $files
            );
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.questions.index')->with('success', 'Questions imported.');
    }

    public function downloadSample(Request $request): \Symfony\Component\HttpFoundation\Response|RedirectResponse
    {
        try {
            return $this->bffDownloadResponse(
                $request,
                '/api/v1/questions/import/sample',
                [],
                'questions_sample.csv',
                'text/csv; charset=UTF-8'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function passagesIndex(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/passages', array_filter([
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.passages.index', [
                'passages' => $this->paginateFromBody($request, $body),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.passages.index', [
                'passages' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function passagesCreate(Request $request): View
    {
        return view('admin.passages.create');
    }

    public function passagesStore(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/passages', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.passages.index')->with('success', 'Passage created.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formMeta(Request $request): array
    {
        $defaults = [
            'passages' => collect(),
            'classes' => collect(),
            'subjects' => collect(),
            'difficulties' => ['easy', 'medium', 'hard'],
            'languages' => [
                'en' => 'English',
                'hi' => 'Hindi',
                'bilingual' => 'English + Hindi',
            ],
            'types' => [
                'mcq' => 'Multiple Choice (MCQ)',
                'true_false' => 'True / False',
                'subjective' => 'Subjective (Descriptive)',
                'summary' => 'Comprehension / Passage',
            ],
            'total' => 0,
        ];

        try {
            $meta = $this->bffGet($request, '/api/v1/questions/meta');
            $defaults['classes'] = collect($meta['classes'] ?? []);
            $defaults['subjects'] = collect($meta['subjects'] ?? []);
            if (is_array($meta['difficulties'] ?? null) && $meta['difficulties'] !== []) {
                $defaults['difficulties'] = $meta['difficulties'];
            }
            if (is_array($meta['languages'] ?? null) && $meta['languages'] !== []) {
                $defaults['languages'] = $meta['languages'];
            }
            if (is_array($meta['types'] ?? null) && $meta['types'] !== []) {
                $defaults['types'] = $meta['types'];
            }
            $defaults['total'] = (int) ($meta['total'] ?? 0);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        try {
            $passagesBody = $this->bffGet($request, '/api/v1/passages', ['per_page' => 100]);
            $rows = $passagesBody['data'] ?? $passagesBody['passages'] ?? [];
            if (is_array($rows)) {
                $defaults['passages'] = web_collect($rows);
            }
        } catch (RuntimeException) {
            // keep empty passages
        }

        return $defaults;
    }
}
