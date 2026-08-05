<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ReportController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        return view('admin.reports.index');
    }

    public function exams(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/exams', array_filter([
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.reports.exams', [
                'exams' => $this->paginateFromBody($request, [
                    'data' => $body['exams'] ?? $body['data'] ?? [],
                    'meta' => $body['meta'] ?? [],
                ]),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.reports.exams', [
                'exams' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function examDetail(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/exams/'.$id, $request->query());
            $exam = $body['exam'] ?? $body['data'] ?? $body;

            return view('admin.reports.exam_detail', [
                'exam' => web_object(is_array($exam) ? $exam : ['id' => $id]),
                'stats' => is_array($body['stats'] ?? null) ? $body['stats'] : [],
                'attempts' => web_collect(is_array($body['attempts'] ?? null) ? $body['attempts'] : []),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.reports.exams')->with('error', $e->getMessage());
        }
    }

    public function exportExamDetail(Request $request, int $id): RedirectResponse
    {
        return back()->with('error', 'Exam detail export is not wired via Admin BFF yet.');
    }

    public function examViolations(Request $request, int $id): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/exams/'.$id.'/violations', $request->query());
            $exam = $body['exam'] ?? ['id' => $id];

            return view('admin.reports.exam_violations', [
                'exam' => web_object(is_array($exam) ? $exam : ['id' => $id]),
                'violations' => $this->paginateFromBody($request, [
                    'data' => $body['violations'] ?? $body['data'] ?? [],
                    'meta' => $body['meta'] ?? [],
                ]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.reports.exams')->with('error', $e->getMessage());
        }
    }

    public function exportExamViolations(Request $request, int $id): RedirectResponse
    {
        return back()->with('error', 'Violations export is not wired via Admin BFF yet.');
    }

    public function violationSnapshot(Request $request, int $violation, string $kind): RedirectResponse
    {
        return back()->with('error', 'Violation snapshots are not wired via Admin BFF yet.');
    }

    public function violationTerminations(Request $request): View
    {
        return view('admin.reports.violation_terminations', [
            'attempts' => $this->emptyPaginator($request, 20),
        ]);
    }

    public function exportViolationTerminations(Request $request): RedirectResponse
    {
        return back()->with('error', 'Export is not wired via Admin BFF yet.');
    }

    public function downloadViolationEvidence(Request $request, int $attempt): RedirectResponse
    {
        return back()->with('error', 'Evidence download is not wired via Admin BFF yet.');
    }

    public function violationTerminationDetail(Request $request, int $attempt): View
    {
        return view('admin.reports.violation_termination_detail', [
            'attempt' => web_object(['id' => $attempt, 'exam_id' => 0]),
        ]);
    }

    public function analytics(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/analytics', $request->query());
            $stats = is_array($body['stats'] ?? null) ? $body['stats'] : [];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $stats = [];
            $body = [];
        }

        return view('admin.reports.analytics', [
            'stats' => $stats,
            'charts' => is_array($body['charts'] ?? null) ? $body['charts'] : [],
        ]);
    }
}
