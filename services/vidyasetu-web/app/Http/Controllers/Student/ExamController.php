<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExamController extends StudentController
{
    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams', $request->query());
            $exams = web_collect($body['data'] ?? []);
            $attempted = collect($body['meta']['attempted_exam_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
        } catch (RuntimeException $e) {
            return view('student.exams.index', [
                'exams' => collect(),
                'attemptedExamIds' => [],
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.exams.index', [
            'exams' => $exams,
            'attemptedExamIds' => $attempted,
            'loadError' => null,
        ]);
    }

    public function mock(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/mock', $request->query());
            $exams = web_collect($body['data'] ?? []);
        } catch (RuntimeException $e) {
            return view('student.exams.mock', [
                'exams' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.exams.mock', [
            'exams' => $exams,
            'loadError' => null,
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
            return view('student.exams.result-pending', [
                'attempt' => null,
                'loadError' => $e->getMessage(),
            ]);
        }

        if (! empty($body['pending'])) {
            return view('student.exams.result-pending', [
                'attempt' => web_object($body['attempt'] ?? null),
                'status' => $body['status'] ?? 'pending',
                'loadError' => null,
            ]);
        }

        $attempts = web_collect($body['attempts'] ?? []);
        if ($attempts->isEmpty() && isset($body['attempt'])) {
            $attempts = web_collect([$body['attempt']]);
        }

        return view('student.exams.result', [
            'allAttempts' => $attempts,
            'student' => web_object($body['student'] ?? (array) student_user()),
            'school' => web_object(is_array($body['school'] ?? null) ? $body['school'] : []),
            'loadError' => null,
        ]);
    }

    public function marksheet(Request $request, int $attempt): \Illuminate\Http\Response|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/results/'.$attempt.'/marksheet');
        } catch (RuntimeException $e) {
            return redirect()->route('student.result', $attempt)->with('error', $e->getMessage());
        }

        $attempts = web_collect($body['attempts'] ?? []);
        if ($attempts->isEmpty() && isset($body['attempt'])) {
            $attempts = web_collect([$body['attempt']]);
        }

        $student = web_object($body['student'] ?? (array) student_user());
        $school = web_object($body['school'] ?? []);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.exams.marksheet_pdf', [
            'allAttempts' => $attempts,
            'student' => $student,
            'school' => $school,
        ])->setPaper('a4');

        $filename = 'Marksheet-'.($student->name ?? 'student').'-'.$attempt.'.pdf';

        return $pdf->download($filename);
    }

    public function live(Request $request, int $id): View|RedirectResponse
    {
        try {
            $list = $this->bffGet($request, '/api/v1/exams', ['per_page' => 100]);
            $mockList = $this->bffGet($request, '/api/v1/exams/mock', ['per_page' => 100]);
        } catch (RuntimeException $e) {
            return redirect()->route('student.exams.index')->with('error', $e->getMessage());
        }

        $examRow = collect(array_merge($list['data'] ?? [], $mockList['data'] ?? []))
            ->first(fn ($row) => (int) ($row['id'] ?? 0) === $id);

        if ($examRow === null) {
            return redirect()->route('student.exams.index')->with('error', 'Exam not found or not available.');
        }

        $exam = web_object($examRow);
        [$instructionItems, $instructionSource, $maxViolations] = $this->resolveInstructionsAndLimits($request, $exam);

        $isMock = ($exam->exam_type ?? '') === 'mock';
        if (! $isMock && ! $request->boolean('begin')) {
            return view('student.exams.live', [
                'exam' => $exam,
                'instructionItems' => $instructionItems,
                'instructionSource' => $instructionSource,
                'preExamMode' => true,
                'questionsData' => [],
                'remainingSeconds' => 0,
                'sessionToken' => '',
                'attempt' => null,
                'maxViolations' => $maxViolations,
                'livekitConfig' => ['enabled' => false],
            ]);
        }

        try {
            $started = $this->bffPost($request, '/api/v1/exams/'.$id.'/start');
        } catch (RuntimeException $e) {
            return redirect()->route('student.exams.index')->with('error', $e->getMessage());
        }

        $questionsData = collect($started['questions'] ?? [])->values()->all();
        $remainingSeconds = (int) ($started['remaining_seconds'] ?? 0);
        $sessionToken = (string) ($started['session_token'] ?? '');
        $attempt = web_object($started['attempt'] ?? null);

        $livekitConfig = ['enabled' => false];
        try {
            $ctx = $this->bffGet($request, '/api/v1/live-exam/context', ['exam_id' => $id]);
            if (is_array($ctx['livekit'] ?? null)) {
                $livekitConfig = $ctx['livekit'];
            }
        } catch (RuntimeException) {
            // LiveKit optional
        }

        if (! empty($livekitConfig['enabled']) && $attempt?->id) {
            $livekitConfig['token_url'] = route('student.exams.livekit_token', $attempt->id);
        }

        $view = $isMock ? 'student.exams.live_mock' : 'student.exams.live';

        return view($view, [
            'exam' => $exam,
            'attempt' => $attempt,
            'questionsData' => $questionsData,
            'remainingSeconds' => $remainingSeconds,
            'sessionToken' => $sessionToken,
            'instructionItems' => $instructionItems,
            'instructionSource' => $instructionSource,
            'preExamMode' => false,
            'maxViolations' => $maxViolations,
            'assignedSetCode' => $attempt->assigned_set_code ?? null,
            'livekitConfig' => $livekitConfig,
        ]);
    }

    public function heartbeat(Request $request, int $id): JsonResponse
    {
        return $this->proxyJson($request, 'post', '/api/v1/exams/'.$id.'/heartbeat', $request->all());
    }

    public function saveAnswers(Request $request, int $id): JsonResponse
    {
        $answers = $request->input('answers', []);
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }

        return $this->proxyJson($request, 'post', '/api/v1/exams/'.$id.'/answers', [
            'session_token' => $request->input('session_token'),
            'answers' => is_array($answers) ? $answers : [],
        ]);
    }

    public function submit(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $answers = $request->input('answers', []);
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }

        $result = $this->bffJson($request, 'post', '/api/v1/exams/'.$id.'/submit', [
            'session_token' => $request->input('session_token'),
            'answers' => is_array($answers) ? $answers : [],
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(
                is_array($result['body']) ? $result['body'] : ['success' => false, 'message' => 'Submit failed.'],
                (int) ($result['status'] ?? 500)
            );
        }

        if (($result['status'] ?? 500) === 200 && is_array($result['body']) && ($result['body']['success'] ?? false)) {
            return redirect()->route('student.results.index')->with('success', 'Exam submitted.');
        }

        $message = is_array($result['body'] ?? null)
            ? ($result['body']['message'] ?? 'Unable to submit exam.')
            : 'Unable to submit exam.';

        return redirect()->route('student.exams.index')->with('error', $message);
    }

    public function logViolation(Request $request, int $id): JsonResponse
    {
        return $this->proxyJson($request, 'post', '/api/v1/exams/'.$id.'/violations', $request->all());
    }

    public function livekitToken(Request $request, int $attemptId): JsonResponse
    {
        return $this->proxyJson($request, 'get', '/api/v1/attempts/'.$attemptId.'/livekit-token');
    }

    public function pollSignals(Request $request, int $attemptId): JsonResponse
    {
        return $this->proxyJson($request, 'get', '/api/v1/attempts/'.$attemptId.'/signals/poll', query: $request->query());
    }

    public function signal(Request $request, int $attemptId): JsonResponse
    {
        return $this->proxyJson($request, 'post', '/api/v1/attempts/'.$attemptId.'/streams/signal', $request->all());
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $query
     */
    private function proxyJson(Request $request, string $method, string $path, array $data = [], array $query = []): JsonResponse
    {
        $result = $this->bffJson($request, $method, $path, $data, $query);
        $body = $result['body'];

        if (is_array($body)) {
            return response()->json($body, (int) ($result['status'] ?? 500));
        }

        return response()->json(['success' => false, 'message' => 'Upstream error.'], (int) ($result['status'] ?? 500));
    }

    /**
     * @return array{0: list<string>, 1: string, 2: int}
     */
    private function resolveInstructionsAndLimits(Request $request, object $exam): array
    {
        $items = $this->normalizeInstructions($exam->instructions ?? null);
        if ($items !== []) {
            return [$items, 'exam', $this->resolveMaxViolations($request)];
        }

        try {
            $body = $this->bffGet($request, '/api/v1/instructions');
        } catch (RuntimeException) {
            return [[], 'none', $this->resolveMaxViolations($request, null)];
        }

        $schoolItems = $this->normalizeInstructions($body['school_instructions'] ?? null);
        if ($schoolItems !== []) {
            return [$schoolItems, 'school', $this->resolveMaxViolations($request, $body)];
        }

        $generalItems = $this->normalizeInstructions($body['general_instructions'] ?? null);
        if ($generalItems !== []) {
            return [$generalItems, 'global', $this->resolveMaxViolations($request, $body)];
        }

        return [[], 'none', $this->resolveMaxViolations($request, $body)];
    }

    /**
     * @param  array<string, mixed>|null  $instructionsBody
     */
    private function resolveMaxViolations(Request $request, ?array $instructionsBody = null): int
    {
        $body = $instructionsBody;
        if ($body === null) {
            try {
                $body = $this->bffGet($request, '/api/v1/instructions');
            } catch (RuntimeException) {
                return 3;
            }
        }

        $limit = $body['max_violations'] ?? null;
        if (is_numeric($limit)) {
            return max(0, min(20, (int) $limit));
        }

        return 3;
    }

    /**
     * @return list<string>
     */
    private function normalizeInstructions(mixed $instructions): array
    {
        if ($instructions === null || $instructions === '') {
            return [];
        }

        if (is_string($instructions)) {
            $decoded = json_decode($instructions, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $instructions = $decoded;
            } else {
                $instructions = preg_split("/\r\n|\n|\r/", $instructions) ?: [];
            }
        }

        if (! is_array($instructions)) {
            return [];
        }

        return collect($instructions)
            ->map(function ($item) {
                if (is_array($item)) {
                    $item = implode(' ', array_filter($item, fn ($value) => is_scalar($value) && trim((string) $value) !== ''));
                }

                return trim((string) $item);
            })
            ->filter()
            ->values()
            ->all();
    }
}
