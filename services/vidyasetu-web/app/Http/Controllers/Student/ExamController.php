<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExamController extends StudentController
{
    public function index(Request $request): View
    {
        // Until exam-list BFF exists, reuse dashboard upcoming exams.
        try {
            $body = $this->bffGet($request, '/api/v1/dashboard');
            $exams = web_collect($body['upcoming_exams'] ?? []);
        } catch (RuntimeException $e) {
            return view('student.exams.index', [
                'exams' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.exams.index', [
            'exams' => $exams,
            'loadError' => null,
        ]);
    }

    public function mock(): View
    {
        return view('student.exams.mock', [
            'exams' => collect(),
            'loadError' => 'Mock exam list will use exam-engine via BFF in a later slice.',
        ]);
    }

    public function history(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/history', $request->query());
        } catch (RuntimeException $e) {
            return view('student.exams.history', [
                'exams' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        $rows = $body['exams'] ?? $body['attempts'] ?? $body['history'] ?? $body['data'] ?? [];

        return view('student.exams.history', [
            'exams' => web_collect(is_array($rows) ? $rows : []),
            'loadError' => null,
        ]);
    }

    public function results(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/results', $request->query());
        } catch (RuntimeException $e) {
            return view('student.exams.results', [
                'grouped' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        if (isset($body['grouped']) && is_array($body['grouped'])) {
            $grouped = collect($body['grouped'])->map(function ($group) {
                return web_collect(is_array($group) ? $group : []);
            });
        } else {
            $rows = web_collect($body['results'] ?? $body['data'] ?? []);
            $grouped = $rows->groupBy(fn ($row) => $row->exam_id ?? $row->exam->id ?? 'unknown');
        }

        return view('student.exams.results', [
            'grouped' => $grouped,
            'loadError' => null,
        ]);
    }

    public function result(Request $request, int $attempt): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/results/'.$attempt);
        } catch (RuntimeException $e) {
            return view('student.exams.result', [
                'attempt' => null,
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.exams.result', [
            'attempt' => web_object($body['attempt'] ?? $body['result'] ?? $body),
            'loadError' => null,
        ]);
    }

    public function live(int $id): View
    {
        return view('student.exams.live', [
            'examId' => $id,
            'loadError' => 'Live exam runtime moves next (exam-engine + proctoring via BFF). UI shell preserved.',
        ]);
    }
}
