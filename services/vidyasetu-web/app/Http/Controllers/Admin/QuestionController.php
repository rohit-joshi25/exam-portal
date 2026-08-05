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
        return view('admin.questions.create', [
            'questionModel' => null,
            'passages' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/questions', $request->except(['_token']));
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

            return view('admin.questions.edit', [
                'questionModel' => web_object(is_array($row) ? $row : ['id' => $question]),
                'passages' => collect(),
            ]);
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
        try {
            $this->bffPost($request, '/api/v1/questions/import', $request->except(['_token']));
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

    public function downloadSample(Request $request): RedirectResponse
    {
        return back()->with('error', 'Sample download proxy is not wired yet.');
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
}
