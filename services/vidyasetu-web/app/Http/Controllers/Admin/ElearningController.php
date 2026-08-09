<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ElearningController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/elearning', array_filter([
                'class' => $request->query('class'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['contents']) ? 'contents' : 'data';

            return view('admin.elearning.index', [
                'contents' => $this->paginateFromBody($request, $body, $key),
                'classes' => web_collect(is_array($body['classes'] ?? null) ? $body['classes'] : []),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.elearning.index', [
                'contents' => $this->emptyPaginator($request, 20),
                'classes' => collect(),
            ]);
        }
    }

    public function create(Request $request): View
    {
        $classes = collect();

        try {
            $body = $this->bffGet($request, '/api/v1/elearning', ['per_page' => 1]);
            $raw = $body['classes'] ?? [];
            if (! is_array($raw) || $raw === []) {
                $students = $this->bffGet($request, '/api/v1/students', ['per_page' => 1]);
                $raw = $students['grades'] ?? $students['classes'] ?? range(1, 12);
            }
            $classes = collect($raw)
                ->map(function ($item) {
                    if (is_array($item)) {
                        $grade = $item['grade'] ?? $item['class'] ?? $item['id'] ?? null;

                        return $grade !== null ? web_object(['grade' => $grade]) : null;
                    }

                    return web_object(['grade' => $item]);
                })
                ->filter()
                ->values();
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $classes = collect(range(1, 12))->map(fn ($g) => web_object(['grade' => $g]));
        }

        if ($classes->isEmpty()) {
            $classes = collect(range(1, 12))->map(fn ($g) => web_object(['grade' => $g]));
        }

        return view('admin.elearning.create', compact('classes'));
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/elearning', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.elearning.index')->with('success', 'E-learning content created.');
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/elearning/'.$id);
            $row = $body['data'] ?? $body['content'] ?? $body;

            return view('admin.elearning.edit', [
                'content' => web_object(is_array($row) ? $row : ['id' => $id]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.elearning.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/elearning/'.$id, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.elearning.index')->with('success', 'E-learning content updated.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffDelete($request, '/api/v1/elearning/'.$id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.elearning.index')->with('success', 'E-learning content deleted.');
    }
}
