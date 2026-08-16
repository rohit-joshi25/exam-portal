<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExamController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams', array_filter([
                'filter' => $request->query('filter'),
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['exams']) ? 'exams' : 'data';

            return view('admin.exams.index', [
                'exams' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.exams.index', [
                'exams' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function liveIndex(Request $request): View
    {
        $request->merge(['filter' => $request->query('filter', 'live')]);

        return $this->index($request);
    }

    public function create(Request $request): View
    {
        $classes = collect();
        $subjects = collect();
        $classSubjects = collect();
        $questionBankStats = [];
        $lastExam = web_object([]);
        $schoolRules = [];

        try {
            $meta = $this->bffGet($request, '/api/v1/questions/meta');
            $classes = collect($meta['classes'] ?? [])->filter()->values();
            $subjects = collect($meta['subjects'] ?? [])->filter()->values();
            $rawPairs = $meta['class_subjects'] ?? $meta['classSubjects'] ?? [];
            if (is_array($rawPairs) && $rawPairs !== []) {
                $classSubjects = collect($rawPairs)->map(fn ($rows) => collect($rows)->values());
            }
            $rawStats = $meta['question_bank_stats'] ?? $meta['questionBankStats'] ?? [];
            if (is_array($rawStats)) {
                $questionBankStats = $rawStats;
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        if ($classSubjects->isEmpty() && $classes->isNotEmpty()) {
            $classSubjects = $classes->mapWithKeys(
                fn ($class) => [(string) $class => $subjects->values()]
            );
        }

        try {
            $examsBody = $this->bffGet($request, '/api/v1/exams', ['per_page' => 1]);
            $rows = $examsBody['data'] ?? $examsBody['exams'] ?? [];
            $first = is_array($rows) ? ($rows[0] ?? null) : null;
            if (is_array($first) && ($first['id'] ?? null)) {
                $lastExam = web_object($first);
            }
        } catch (RuntimeException) {
            // keep empty last exam
        }

        try {
            $rulesBody = $this->bffGet($request, '/api/v1/settings/exam-rules');
            $schoolRules = is_array($rulesBody['exam_rules'] ?? null) ? $rulesBody['exam_rules'] : [];
        } catch (RuntimeException) {
            $schoolRules = [];
        }

        $sessionStart = (int) now()->format('n') >= 4
            ? (int) now()->format('Y')
            : (int) now()->format('Y') - 1;

        $defaultInstructions = [];
        $lastInstructions = $lastExam->instructions ?? null;
        if (is_string($lastInstructions) && $lastInstructions !== '') {
            $decoded = json_decode($lastInstructions, true);
            $defaultInstructions = is_array($decoded) ? array_values(array_filter($decoded)) : [];
        } elseif (is_array($lastInstructions)) {
            $defaultInstructions = array_values(array_filter($lastInstructions));
        } elseif (! empty($schoolRules['default_instructions'])) {
            $defaultInstructions = array_values(array_filter(
                preg_split("/\r\n|\n|\r/", (string) $schoolRules['default_instructions']) ?: []
            ));
        }

        $defaults = [
            'duration_minutes' => (int) ($schoolRules['default_duration'] ?? 60),
            'shuffle_questions' => (bool) ($schoolRules['shuffle_questions'] ?? true),
            'shuffle_options' => true,
            'negative_marking' => false,
            'negative_marks' => 0.25,
            'result_release_mode' => $schoolRules['result_release_mode'] ?? 'immediate',
            'disable_copy_paste' => (bool) ($schoolRules['disable_copy_paste'] ?? false),
            'full_screen_mode' => (bool) ($schoolRules['full_screen_mode'] ?? false),
            'academic_session' => $sessionStart.'–'.substr((string) ($sessionStart + 1), -2),
        ];

        $selectedClass = old('class', $lastExam->class ?? null);
        if ($selectedClass) {
            $subjects = collect($classSubjects->get((string) $selectedClass) ?? $subjects);
        }

        return view('admin.exams.create', [
            'classes' => $classes,
            'classSubjects' => $classSubjects,
            'subjects' => $subjects,
            'lastExam' => $lastExam,
            'schoolRules' => $schoolRules,
            'questionBankStats' => $questionBankStats === [] ? new \stdClass() : $questionBankStats,
            'defaultInstructions' => $defaultInstructions === [] ? [''] : $defaultInstructions,
            'defaults' => $defaults,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/exams', $request->except(['_token']));
            $exam = $body['data'] ?? $body['exam'] ?? $body;
            $id = is_array($exam) ? (int) ($exam['id'] ?? 0) : 0;
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($id > 0) {
            return redirect()->route('admin.exams.setup', $id)->with('success', 'Exam created.');
        }

        return redirect()->route('admin.exams.index')->with('success', 'Exam created.');
    }

    public function show(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id);
            $row = $body['data'] ?? $body['exam'] ?? $body;
            if (! is_array($row)) {
                $row = ['id' => $id];
            }

            $exam = web_object($row);
            $blocks = web_collect_or_empty(
                $body['blocks']
                ?? $row['monitor_blocks']
                ?? $row['monitorBlocks']
                ?? []
            );
            $blocks = $blocks->map(function ($block) {
                $students = $block->students ?? null;
                $attempts = $block->attempts ?? null;
                if ($students instanceof \Illuminate\Support\Collection && $students->isNotEmpty()) {
                    $block->attempts = $students;
                } elseif (! ($attempts instanceof \Illuminate\Support\Collection)) {
                    $block->attempts = web_collect_or_empty(is_array($attempts) ? $attempts : []);
                }
                if (! ($block->students instanceof \Illuminate\Support\Collection)) {
                    $block->students = $block->attempts instanceof \Illuminate\Support\Collection
                        ? $block->attempts
                        : collect();
                }

                return $block;
            });
            $exam->monitorBlocks = $blocks;
            $attempts = web_collect_or_empty($body['attempts'] ?? $row['attempts'] ?? []);
            $questions = web_collect_or_empty($body['questions'] ?? $row['questions'] ?? []);
            $exam->questions = $questions;

            return view('admin.exams.show', [
                'exam' => $exam,
                'questions' => $questions,
                'attempts' => $attempts,
                'attemptOptions' => $attempts,
                'assignableMonitors' => web_collect_or_empty(
                    $body['assignable_monitors']
                    ?? $body['assignable_sub_superadmins']
                    ?? []
                ),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id);
            $row = $body['data'] ?? $body['exam'] ?? $body;

            return view('admin.exams.edit', [
                'exam' => web_object(is_array($row) ? $row : ['id' => $id]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/exams/'.$id, $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.exams.show', $id)->with('success', 'Exam updated.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        return back()->with('error', 'Exam delete is not available on exam-engine API yet.');
    }

    public function setup(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id);
            $row = $body['data'] ?? $body['exam'] ?? $body;

            return view('admin.exams.setup', [
                'exam' => web_object(is_array($row) ? $row : ['id' => $id]),
                'step' => $request->query('step', 'questions'),
                'questions' => web_collect(is_array($body['questions'] ?? null) ? $body['questions'] : []),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }
    }

    public function questions(Request $request, int $id): View|RedirectResponse
    {
        $request->merge(['step' => 'questions']);

        return $this->setup($request, $id);
    }

    public function attachQuestions(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/exams/'.$id.'/questions', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Questions attached.');
    }

    public function schedule(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id);
            $row = $body['data'] ?? $body['exam'] ?? $body;

            return view('admin.exams.schedule', [
                'exam' => web_object(is_array($row) ? $row : ['id' => $id]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.index')->with('error', $e->getMessage());
        }
    }

    public function storeSchedule(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPut($request, '/api/v1/exams/'.$id.'/schedule', $request->except(['_token', '_method']));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.exams.setup', ['id' => $id, 'step' => 'launch'])->with('success', 'Schedule saved.');
    }

    public function publish(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/publish', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Exam published.');
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/close', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Exam closed.');
    }

    public function monitor(Request $request, int $id): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/live');
            $examBody = is_array($body['exam'] ?? null) ? $body['exam'] : [];
            $examRow = $examBody['data'] ?? $examBody['exam'] ?? $examBody;
            $live = is_array($body['live'] ?? null) ? $body['live'] : [];

            return view('admin.exams.monitor', [
                'exam' => web_object(is_array($examRow) && $examRow !== [] ? $examRow : ['id' => $id, 'title' => 'Exam #'.$id]),
                'attempts' => web_collect(is_array($live['attempts'] ?? null) ? $live['attempts'] : []),
                'liveError' => $body['live_error'] ?? null,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.exams.monitor', [
                'exam' => web_object(['id' => $id, 'title' => 'Exam #'.$id]),
                'attempts' => collect(),
                'liveError' => $e->getMessage(),
            ]);
        }
    }

    public function monitorData(Request $request, int $id): JsonResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/live');
            $live = is_array($body['live'] ?? null) ? $body['live'] : [];

            return response()->json([
                'success' => true,
                'exam_id' => $id,
                'attempts' => $live['attempts'] ?? [],
                'live' => $live,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'attempts' => []], 502);
        }
    }

    public function monitorBlocksIndex(Request $request, int $id): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/monitor-blocks');

            return view('admin.exams.monitor-blocks', $this->monitorBlocksViewData($id, $body));
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return $this->comingSoon('Monitor Blocks', $e->getMessage());
        }
    }

    public function monitorBlocksStore(Request $request, int $id): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/exams/'.$id.'/monitor-blocks', $request->except(['_token']));

            return back()->with('success', $body['message'] ?? 'Monitoring block created successfully.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function monitorBlocksAutoAssign(Request $request, int $id): RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/exams/'.$id.'/monitor-blocks/auto-assign', $request->except(['_token']));

            return back()->with('success', $body['message'] ?? 'Students auto-assigned into monitoring blocks.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function monitorBlocksUpdate(Request $request, int $id, int $block): RedirectResponse
    {
        try {
            $body = $this->bffPut($request, '/api/v1/exams/'.$id.'/monitor-blocks/'.$block, $request->except(['_token', '_method']));

            return back()->with('success', $body['message'] ?? 'Monitoring block updated.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function monitorBlocksDestroy(Request $request, int $id, int $block): RedirectResponse
    {
        try {
            $body = $this->bffDelete($request, '/api/v1/exams/'.$id.'/monitor-blocks/'.$block);

            return back()->with('success', $body['message'] ?? 'Monitoring block removed.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function monitorStudentsMove(Request $request, int $id, int $student): RedirectResponse
    {
        try {
            $body = $this->bffPost(
                $request,
                '/api/v1/exams/'.$id.'/students/'.$student.'/monitor-block',
                $request->except(['_token', '_method'])
            );

            return back()->with('success', $body['message'] ?? 'Student block updated.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function monitorStudentsBulkMove(Request $request, int $id): RedirectResponse
    {
        try {
            $body = $this->bffPost(
                $request,
                '/api/v1/exams/'.$id.'/students/bulk-monitor-block',
                $request->except(['_token'])
            );

            return back()->with('success', $body['message'] ?? 'Students assigned successfully.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function practice(Request $request): View
    {
        $request->merge(['filter' => 'practice']);

        try {
            $body = $this->bffGet($request, '/api/v1/exams', array_filter([
                'exam_type' => 'mock',
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));
            $key = isset($body['exams']) ? 'exams' : 'data';

            return view('admin.exams.practice', [
                'exams' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.exams.practice', [
                'exams' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function practiceSolutions(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams', array_filter([
                'exam_type' => 'mock',
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));
            $key = isset($body['exams']) ? 'exams' : 'data';

            return view('admin.exams.practice-solutions', [
                'exams' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.exams.practice-solutions', [
                'exams' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function solution(Request $request, int $exam): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$exam.'/solution');
            $examRow = $body['exam'] ?? ['id' => $exam];
            $questions = web_collect(is_array($body['questions'] ?? null) ? $body['questions'] : []);

            return view('admin.exams.solution', [
                'exam' => web_object(is_array($examRow) ? $examRow : ['id' => $exam]),
                'questions' => $questions,
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.exams.practice.solutions')->with('error', $e->getMessage());
        }
    }

    public function terminateAttempt(Request $request, int $attemptId): RedirectResponse|JsonResponse
    {
        try {
            $this->bffPost($request, '/api/v1/attempts/'.$attemptId.'/terminate', $request->except(['_token']));
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Attempt terminated.');
    }

    public function forceSubmitAttempt(Request $request, int $attemptId): RedirectResponse|JsonResponse
    {
        try {
            $this->bffPost($request, '/api/v1/attempts/'.$attemptId.'/force-submit', $request->except(['_token']));
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Attempt force-submitted.');
    }

    public function extendAttempt(Request $request, int $attemptId): RedirectResponse|JsonResponse
    {
        try {
            $this->bffPost($request, '/api/v1/attempts/'.$attemptId.'/extend', $request->except(['_token']));
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Attempt time extended.');
    }

    public function resultsPending(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/results/pending', array_filter([
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));
            $key = isset($body['attempts']) ? 'attempts' : 'data';

            return view('admin.results.pending', [
                'attempts' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.results.pending', [
                'attempts' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function resultsAttempts(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/results/attempts', array_filter([
                'class' => $request->query('class'),
                'exam_id' => $request->query('exam_id'),
                'approval_status' => $request->query('approval_status'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));
            $key = isset($body['attempts']) ? 'attempts' : 'data';

            return view('admin.results.attempts', [
                'attempts' => $this->paginateFromBody($request, $body, $key),
                'classes' => web_collect(is_array($body['classes'] ?? null) ? $body['classes'] : []),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.results.attempts', [
                'attempts' => $this->emptyPaginator($request, 20),
                'classes' => collect(),
            ]);
        }
    }

    public function viewAttempt(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/attempts/'.$id);
            $attemptRow = $body['attempt'] ?? $body['data'] ?? null;
            if (! is_array($attemptRow)) {
                return redirect()->route('admin.results.attempts')->with('error', 'Attempt not found.');
            }

            $answers = web_collect(is_array($attemptRow['answers'] ?? null) ? $attemptRow['answers'] : []);
            $attempt = web_object($attemptRow);
            $attempt->answers = $answers;
            if (isset($attemptRow['user']) && is_array($attemptRow['user'])) {
                $attempt->user = web_object($attemptRow['user']);
            }
            if (isset($attemptRow['exam']) && is_array($attemptRow['exam'])) {
                $attempt->exam = web_object($attemptRow['exam']);
            }

            return view('admin.results.view-attempt', [
                'attempt' => $attempt,
                'questions' => web_collect(is_array($body['questions'] ?? null) ? $body['questions'] : []),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.results.attempts')->with('error', $e->getMessage());
        }
    }

    public function approveResult(Request $request, int $attempt): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/attempts/'.$attempt.'/approve', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Result approved.');
    }

    public function rejectResult(Request $request, int $attempt): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/attempts/'.$attempt.'/reject', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Result rejected.');
    }

    public function resultsList(Request $request): View
    {
        return view('admin.results.list', [
            'attempts' => $this->emptyPaginator($request, 20),
        ]);
    }

    public function markAnswerCorrect(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/answers/'.$id.'/correct');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $body['status'] ?? 'correct',
                'marks' => $body['marks'] ?? 0,
            ]);
        }

        return back()->with('success', 'Answer marked correct.');
    }

    public function markAnswerWrong(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/answers/'.$id.'/wrong');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $body['status'] ?? 'wrong',
            ]);
        }

        return back()->with('success', 'Answer marked wrong.');
    }

    public function requestStream(Request $request, int $attemptId): JsonResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/attempts/'.$attemptId.'/streams/request', $request->except(['_token']));

            return response()->json($body);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }
    }

    public function liveKitToken(Request $request, int $attemptId): JsonResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/attempts/'.$attemptId.'/livekit-token');

            return response()->json($body);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }
    }

    public function streamPoll(Request $request, string $streamId): JsonResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/streams/'.$streamId.'/poll');

            return response()->json($body);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'signals' => []], 502);
        }
    }

    public function streamSignal(Request $request, string $streamId): JsonResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/streams/'.$streamId.'/signal', $request->except(['_token']));

            return response()->json($body);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 502);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function monitorBlocksViewData(int $examId, array $body): array
    {
        $examRow = is_array($body['exam'] ?? null) ? $body['exam'] : ['id' => $examId];
        $blocks = collect($body['blocks'] ?? [])->map(function ($row) {
            $block = web_object(is_array($row) ? $row : (array) $row);
            $students = is_array($row['students'] ?? null) ? $row['students'] : [];
            $block->students = web_collect($students);
            $block->assignee = isset($row['assignee']) && is_array($row['assignee'])
                ? web_object($row['assignee'])
                : null;

            return $block;
        });

        $exam = web_object($examRow) ?? web_object(['id' => $examId]);
        $exam->monitorBlocks = $blocks;

        $attempts = collect($body['attempts'] ?? [])->map(fn ($row) => web_object(is_array($row) ? $row : (array) $row));

        return [
            'exam' => $exam,
            'rosterStudents' => web_collect(is_array($body['roster_students'] ?? null) ? $body['roster_students'] : []),
            'attemptsByUser' => $attempts->keyBy(fn ($a) => (int) ($a->user_id ?? 0)),
            'assignableMonitors' => web_collect(is_array($body['assignable_monitors'] ?? null) ? $body['assignable_monitors'] : []),
        ];
    }
}
