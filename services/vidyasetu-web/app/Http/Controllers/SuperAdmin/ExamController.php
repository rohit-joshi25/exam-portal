<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExamController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        $schools = $this->schoolsOptions($request);

        try {
            $body = $this->bffGet($request, '/api/v1/exams', array_filter([
                'school_id' => $request->query('school_id'),
                'filter' => $request->query('filter'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['exams']) ? 'exams' : 'data';

            return view('superadmin.exams.index', [
                'exams' => $this->paginateFromBody($request, $body, $key),
                'schools' => $schools,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.exams.index', [
                'exams' => $this->emptyPaginator($request, 20),
                'schools' => $schools,
            ]);
        }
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
            $questions = web_collect_or_empty(
                $body['questions']
                ?? $row['questions']
                ?? []
            );
            $blocks = web_collect_or_empty(
                $body['blocks']
                ?? $row['monitor_blocks']
                ?? $row['monitorBlocks']
                ?? []
            );
            $exam->monitorBlocks = $blocks;
            $exam->questions = $questions;
            $attempts = web_collect_or_empty($body['attempts'] ?? $row['attempts'] ?? []);
            $exam->attempts = $attempts;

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

            $assignable = web_collect_or_empty(
                $body['assignable_sub_superadmins']
                ?? $body['assignable_monitors']
                ?? $row['assignable_sub_superadmins']
                ?? []
            );

            return view('superadmin.exams.show', [
                'exam' => $exam,
                'questions' => $questions,
                'blocks' => $blocks,
                'attempts' => $attempts,
                'attemptOptions' => $attempts,
                'assignableSubSuperAdmins' => $assignable,
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.exams.index')->with('error', $e->getMessage());
        }
    }

    public function forceClose(Request $request, int $id): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/exams/'.$id.'/close', $request->except(['_token']));
        } catch (RuntimeException $e) {
            // Fallback: some BFFs expose close under admin-style path only.
            try {
                $this->bffPost($request, '/api/v1/exams/'.$id.'/force-close', $request->except(['_token']));
            } catch (RuntimeException $inner) {
                return back()->with('error', $inner->getMessage());
            }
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

            return view('superadmin.exams.monitor', [
                'exam' => web_object(is_array($examRow) && $examRow !== [] ? $examRow : ['id' => $id, 'title' => 'Exam #'.$id]),
                'attempts' => web_collect(is_array($live['attempts'] ?? null) ? $live['attempts'] : []),
                'liveError' => $body['live_error'] ?? null,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.exams.monitor', [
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

    public function violationSummary(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/violations', array_filter([
                'school_id' => $request->query('school_id'),
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $violations = $this->paginateFromBody($request, [
                'data' => $body['violations'] ?? $body['data'] ?? [],
                'meta' => $body['meta'] ?? [],
            ]);
            $schools = web_collect(is_array($body['schools'] ?? null) ? $body['schools'] : []);
            if ($schools->isEmpty()) {
                $schools = $this->schoolsOptions($request);
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $violations = $this->emptyPaginator($request, 20);
            $schools = $this->schoolsOptions($request);
        }

        return view('superadmin.exams.violation_summary', compact('violations', 'schools'));
    }

    public function monitorBlocksIndex(Request $request, int $id): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/exams/'.$id.'/monitor-blocks');

            return view('superadmin.exams.monitor-blocks', $this->monitorBlocksViewData($id, $body));
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.coming-soon', [
                'title' => 'Monitor Blocks',
                'feature' => 'Exam Monitor Blocks',
                'description' => $e->getMessage(),
            ]);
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
