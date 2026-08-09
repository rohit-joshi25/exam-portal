<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        $totalExams = 0;
        $totalAttempts = 0;
        $totalViolations = 0;

        try {
            $body = $this->bffGet($request, '/api/v1/reports/analytics', $request->query());
            $stats = is_array($body['stats'] ?? null) ? $body['stats'] : $body;
            $totalExams = (int) ($stats['total_exams'] ?? $body['total_exams'] ?? 0);
            $totalAttempts = (int) ($stats['total_attempts'] ?? $body['total_attempts'] ?? 0);
            $totalViolations = (int) ($stats['total_violations'] ?? $body['total_violations'] ?? 0);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        return view('admin.reports.index', compact('totalExams', 'totalAttempts', 'totalViolations'));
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

    public function exportExamDetail(Request $request, int $id): Response|RedirectResponse
    {
        try {
            return $this->bffDownloadResponse(
                $request,
                '/api/v1/reports/exams/'.$id.'/export',
                $request->query(),
                'exam_report_'.$id.'.csv'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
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

    public function exportExamViolations(Request $request, int $id): Response|RedirectResponse
    {
        try {
            return $this->bffDownloadResponse(
                $request,
                '/api/v1/reports/exams/'.$id.'/violations/export',
                $request->query(),
                'exam_violations_'.$id.'.csv'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function violationSnapshot(Request $request, int $violation, string $kind): Response|RedirectResponse
    {
        if (! in_array($kind, ['face', 'screen'], true)) {
            abort(404);
        }

        try {
            return $this->bffDownloadResponse(
                $request,
                '/api/v1/reports/violations/'.$violation.'/snapshot/'.$kind,
                [],
                $kind.'_snapshot_'.$violation.'.jpg',
                'image/jpeg'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function violationTerminations(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/violation-terminations', array_filter([
                'status_filter' => $request->query('status_filter'),
                'exam_id' => $request->query('exam_id'),
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.reports.violation_terminations', [
                'attempts' => $this->paginateFromBody($request, [
                    'data' => $body['attempts'] ?? $body['data'] ?? [],
                    'meta' => $body['meta'] ?? [],
                ]),
                'stats' => is_array($body['stats'] ?? null) ? $body['stats'] : [
                    'total' => 0,
                    'eliminated' => 0,
                    'this_month' => 0,
                    'unique_exams' => 0,
                ],
                'exams' => web_collect(is_array($body['exams'] ?? null) ? $body['exams'] : []),
                'violationTypes' => web_collect(is_array($body['violation_types'] ?? null) ? $body['violation_types'] : []),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.reports.violation_terminations', [
                'attempts' => $this->emptyPaginator($request, 20),
                'stats' => ['total' => 0, 'eliminated' => 0, 'this_month' => 0, 'unique_exams' => 0],
                'exams' => collect(),
                'violationTypes' => collect(),
            ]);
        }
    }

    public function exportViolationTerminations(Request $request): Response|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/violation-terminations', array_filter([
                'status_filter' => $request->query('status_filter'),
                'exam_id' => $request->query('exam_id'),
                'search' => $request->query('search'),
                'per_page' => 5000,
                'page' => 1,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $rows = $body['attempts'] ?? $body['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Attempt ID', 'Student', 'Admission', 'Exam', 'Status', 'Violations', 'Reason', 'Updated At']);
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                fputcsv($file, [
                    $row['id'] ?? '',
                    $row['user']['name'] ?? '',
                    $row['user']['admission_number'] ?? '',
                    $row['exam']['title'] ?? '',
                    $row['status'] ?? '',
                    $row['violations_count'] ?? '',
                    $row['terminated_reason'] ?? '',
                    $row['updated_at'] ?? '',
                ]);
            }
            fclose($file);
        }, 'violation-terminations-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function downloadViolationEvidence(Request $request, int $attempt): Response|RedirectResponse
    {
        try {
            return $this->bffDownloadResponse(
                $request,
                '/api/v1/reports/violation-terminations/'.$attempt.'/evidence',
                [],
                'violation_evidence_'.$attempt.'.zip',
                'application/zip'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function violationTerminationDetail(Request $request, int $attempt): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/violation-terminations/'.$attempt);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.reports.violation-terminations')->with('error', $e->getMessage());
        }

        $attemptRow = $body['attempt'] ?? null;
        if (! is_array($attemptRow)) {
            return redirect()->route('admin.reports.violation-terminations')->with('error', 'Attempt not found.');
        }

        $attemptObj = web_object($attemptRow);
        if (isset($attemptRow['user']) && is_array($attemptRow['user'])) {
            $attemptObj->user = web_object($attemptRow['user']);
        }
        if (isset($attemptRow['exam']) && is_array($attemptRow['exam'])) {
            $attemptObj->exam = web_object($attemptRow['exam']);
            $attemptObj->exam_id = $attemptRow['exam']['id'] ?? ($attemptRow['exam_id'] ?? 0);
        }

        $evidenceItems = collect(is_array($body['evidence_items'] ?? null) ? $body['evidence_items'] : [])
            ->map(function (array $item) {
                $violation = web_object(is_array($item['violation'] ?? null) ? $item['violation'] : []);
                $id = (int) ($violation->id ?? 0);

                return (object) [
                    'violation' => $violation,
                    'face_url' => ! empty($item['face_available']) && $id
                        ? route('admin.reports.exams.violations.snapshot', ['violation' => $id, 'kind' => 'face'])
                        : null,
                    'screen_url' => ! empty($item['screen_available']) && $id
                        ? route('admin.reports.exams.violations.snapshot', ['violation' => $id, 'kind' => 'screen'])
                        : null,
                ];
            });

        $evidenceItemsChronological = $evidenceItems
            ->sortBy(fn ($item) => $item->violation->occurred_at ?? '')
            ->values();

        return view('admin.reports.violation_termination_detail', [
            'attempt' => $attemptObj,
            'evidenceItems' => $evidenceItems,
            'evidenceItemsChronological' => $evidenceItemsChronological,
            'finalEvidence' => $evidenceItems->first(),
            'hasAnySnapshots' => (bool) ($body['has_any_snapshots'] ?? false),
            'isEliminated' => (bool) ($body['is_eliminated'] ?? false),
        ]);
    }

    public function analytics(Request $request): View
    {
        $totalExams = 0;
        $totalAttempts = 0;
        $overallAvgScore = 0;
        $totalStudents = 0;
        $subjectPerformance = collect();
        $classPerformance = collect();

        try {
            $body = $this->bffGet($request, '/api/v1/reports/analytics', $request->query());
            $stats = is_array($body['stats'] ?? null) ? $body['stats'] : [];

            $totalExams = (int) ($body['total_exams'] ?? $stats['total_exams'] ?? 0);
            $totalAttempts = (int) ($body['total_attempts'] ?? $stats['total_attempts'] ?? 0);
            $overallAvgScore = (float) ($body['overall_avg_score'] ?? $stats['overall_avg_score'] ?? 0);
            $totalStudents = (int) ($body['total_students'] ?? $stats['total_students'] ?? 0);

            $subjectRows = $body['subject_performance'] ?? $body['charts']['subject_performance'] ?? [];
            $classRows = $body['class_performance'] ?? $body['charts']['class_performance'] ?? [];
            $subjectPerformance = collect(is_array($subjectRows) ? $subjectRows : [])->map(function ($row) {
                $row = is_array($row) ? $row : (array) $row;

                return (object) [
                    'subject' => $row['subject'] ?? 'Unknown',
                    'average_percentage' => (float) ($row['average_percentage'] ?? $row['avg'] ?? 0),
                ];
            });
            $classPerformance = collect(is_array($classRows) ? $classRows : [])->map(function ($row) {
                $row = is_array($row) ? $row : (array) $row;

                return (object) [
                    'class' => $row['class'] ?? $row['grade'] ?? 'Unknown',
                    'average_percentage' => (float) ($row['average_percentage'] ?? $row['avg'] ?? 0),
                ];
            });
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        return view('admin.reports.analytics', compact(
            'totalExams',
            'totalAttempts',
            'overallAvgScore',
            'totalStudents',
            'subjectPerformance',
            'classPerformance'
        ));
    }
}
