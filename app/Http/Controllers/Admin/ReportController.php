<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithReportingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Support\ViolationReference;
use App\Models\User;
use App\Services\ExamViolationSnapshotService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    use InteractsWithReportingService;

    public function index()
    {
        return redirect()->route('admin.reports.exams');
    }

    public function exams(Request $request)
    {
        $query = array_filter([
            'search' => $request->string('search')->toString() ?: null,
            'page' => $request->integer('page') ?: null,
            'per_page' => 15,
        ], fn ($v) => $v !== null && $v !== '');

        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminExams($token, $refresh, $query)
        );

        $exams = $this->reportingPaginator($request, $body['exams'] ?? [], $body['meta'] ?? []);

        return view('admin.reports.exams', compact('exams'));
    }

    public function examDetail(Request $request, $id)
    {
        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminExamDetail($token, $refresh, (int) $id, [
                'page' => $request->integer('page') ?: 1,
                'per_page' => 20,
            ])
        );

        $exam = (object) ($body['exam'] ?? []);
        $attempts = $this->reportingPaginator($request, $body['attempts'] ?? [], $body['meta'] ?? []);
        $rankedAttempts = $this->reportingObjects($body['ranked_attempts'] ?? []);
        $rankingMeta = $this->buildRankingMeta($rankedAttempts, (float) ($exam->total_marks ?? 0));

        $stats = $body['stats'] ?? [];
        $totalAttempts = (int) ($stats['total_attempts'] ?? 0);
        $avgScore = (float) ($stats['avg_score'] ?? 0);
        $maxScore = (float) ($stats['max_score'] ?? 0);
        $minScore = (float) ($stats['min_score'] ?? 0);
        $passed = (int) ($stats['passed'] ?? 0);

        return view('admin.reports.exam_detail', compact(
            'exam',
            'attempts',
            'totalAttempts',
            'avgScore',
            'maxScore',
            'minScore',
            'passed',
            'rankingMeta'
        ));
    }

    public function analytics(Request $request)
    {
        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminAnalytics($token, $refresh)
        );

        $totalExams = (int) ($body['total_exams'] ?? 0);
        $totalAttempts = (int) ($body['total_attempts'] ?? 0);
        $overallAvgScore = $body['overall_avg_score'] ?? 0;
        $totalStudents = (int) ($body['total_students'] ?? 0);
        $subjectPerformance = collect($body['subject_performance'] ?? []);
        $classPerformance = collect($body['class_performance'] ?? []);

        return view('admin.reports.analytics', compact(
            'totalExams', 'totalAttempts', 'overallAvgScore', 'totalStudents', 'subjectPerformance', 'classPerformance'
        ));
    }

    public function exportExamDetail(Request $request, $id)
    {
        return $this->streamReportingExport(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminExamDetailExport($token, $refresh, (int) $id),
            'exam_report_'.$id.'_'.now()->format('Ymd').'.csv',
        );
    }

    private function buildRankingMeta($rankedAttempts, $totalMarks): array
    {
        $attemptRanks = [];
        $levelGroups = [];
        $overallTopper = null;

        foreach ($rankedAttempts->values() as $index => $attempt) {
            $level = $attempt->user?->grade ?: 'Unassigned';
            $levelGroups[$level] ??= collect();

            $levelRank = $levelGroups[$level]->count() + 1;
            $overallRank = $index + 1;
            $percentage = $totalMarks > 0
                ? round((($attempt->score ?? 0) / $totalMarks) * 100, 2)
                : 0;

            $rankPayload = [
                'attempt' => $attempt,
                'overall_rank' => $overallRank,
                'level_rank' => $levelRank,
                'level' => $level,
                'percentage' => $percentage,
            ];

            $attemptRanks[$attempt->id] = $rankPayload;
            $levelGroups[$level]->push($rankPayload);

            if ($overallTopper === null) {
                $overallTopper = $rankPayload;
            }
        }

        return [
            'attemptRanks' => $attemptRanks,
            'levelGroups' => collect($levelGroups)->sortKeys(),
            'overallTopper' => $overallTopper,
            'rankedCount' => count($attemptRanks),
        ];
    }

    public function examViolations(Request $request, $id)
    {
        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminExamViolations($token, $refresh, (int) $id, array_filter([
                'reference' => $request->string('reference')->toString() ?: null,
                'page' => $request->integer('page') ?: null,
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''))
        );

        $exam = (object) ($body['exam'] ?? []);
        $violations = $this->reportingPaginator($request, $body['violations'] ?? [], $body['meta'] ?? []);

        return view('admin.reports.exam_violations', compact('exam', 'violations'));
    }

    public function exportExamViolations(Request $request, $id)
    {
        return $this->streamReportingExport(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->adminExamViolationsExport($token, $refresh, (int) $id),
            'exam_violations_'.$id.'_'.now()->format('Ymd').'.csv',
        );
    }

    public function violationSnapshot($violationId, string $kind)
    {
        $admin = auth('admin')->user();

        if (!in_array($kind, ['face', 'screen'], true)) {
            abort(404);
        }

        $column = $kind === 'face' ? 'face_snapshot_path' : 'screen_snapshot_path';

        $violation = DB::table('exam_violations')
            ->join('exam_attempts', 'exam_violations.attempt_id', '=', 'exam_attempts.id')
            ->join('exams', 'exam_attempts.exam_id', '=', 'exams.id')
            ->where('exam_violations.id', $violationId)
            ->where('exams.school_id', $admin->school_id)
            ->select('exam_violations.*')
            ->first();

        if (!$violation) {
            abort(404);
        }

        if ($violation->snapshots_expire_at && now()->greaterThan(\Carbon\Carbon::parse($violation->snapshots_expire_at))) {
            abort(410, 'Snapshot expired');
        }

        $path = $violation->{$column};

        $snapshots = app(ExamViolationSnapshotService::class);

        if ($snapshots->pathAvailable($path, $violation->snapshots_expire_at)) {
            $contents = $snapshots->contentsForPath($path);
            if (is_string($contents) && $contents !== '') {
                $isPng = str_starts_with($contents, "\x89PNG") || str_ends_with(strtolower((string) $path), '.png');

                return response($contents, 200, [
                    'Content-Type' => $isPng ? 'image/png' : 'image/jpeg',
                    'Cache-Control' => 'private, max-age=3600',
                ]);
            }

            $signed = $snapshots->signedUrlForPath($path);
            if ($signed) {
                return redirect()->away($signed);
            }
        }

        abort(404);
    }

    public function violationTerminations(Request $request)
    {
        $admin = auth('admin')->user();
        $schoolId = $admin->school_id;

        $baseQuery = $this->violationAttemptsQuery($schoolId, $request);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'eliminated' => $this->violationAttemptsQuery($schoolId, $request, 'eliminated')->count(),
            'this_month' => (clone $baseQuery)->where('updated_at', '>=', now()->startOfMonth())->count(),
            'unique_exams' => (clone $baseQuery)->distinct('exam_id')->count('exam_id'),
        ];

        $attempts = (clone $baseQuery)
            ->with([
                'user',
                'exam',
                'violations' => fn ($q) => $q->orderByDesc('occurred_at')->limit(1),
            ])
            ->paginate(20)
            ->withQueryString();

        $exams = Exam::where('school_id', $schoolId)->orderBy('title')->get(['id', 'title', 'class']);

        $violationTypes = ExamViolation::query()
            ->whereHas('attempt.exam', fn ($q) => $q->where('school_id', $schoolId))
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('admin.reports.violation_terminations', compact(
            'attempts',
            'stats',
            'exams',
            'violationTypes'
        ));
    }

    public function violationTerminationDetail($attemptId)
    {
        $admin = auth('admin')->user();

        $attempt = ExamAttempt::with([
            'user',
            'exam',
            'violations' => fn ($q) => $q->orderByDesc('occurred_at'),
        ])
            ->withCount('violations')
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations')
            ->findOrFail($attemptId);

        $isEliminated = $attempt->status === 'terminated'
            && str_contains(strtolower($attempt->terminated_reason ?? ''), 'violation');

        $evidenceItems = $attempt->violations->map(function (ExamViolation $violation) {
            return (object) [
                'violation' => $violation,
                'face_url' => $this->violationSnapshotUrl($violation, 'face') ?: null,
                'screen_url' => $this->violationSnapshotUrl($violation, 'screen') ?: null,
            ];
        });

        $evidenceItemsChronological = $evidenceItems
            ->sortBy(fn ($item) => $item->violation->occurred_at)
            ->values();

        $finalEvidence = $evidenceItems->first();
        $hasAnySnapshots = $evidenceItems->contains(
            fn ($item) => $item->face_url || $item->screen_url
        );

        return view('admin.reports.violation_termination_detail', compact(
            'attempt',
            'evidenceItems',
            'evidenceItemsChronological',
            'finalEvidence',
            'hasAnySnapshots',
            'isEliminated'
        ));
    }

    public function downloadViolationEvidence($attemptId)
    {
        $admin = auth('admin')->user();

        $attempt = ExamAttempt::with([
            'user',
            'exam',
            'violations' => fn ($q) => $q->orderBy('occurred_at'),
        ])
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations')
            ->findOrFail($attemptId);

        if (!class_exists(\ZipArchive::class)) {
            return back()->with('error', 'ZIP support is not available on this server.');
        }

        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $safeAdmission = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $attempt->user->admission_number ?? (string) $attempt->id);
        $zipFileName = 'violation_evidence_' . $safeAdmission . '_' . now()->format('YmdHis') . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFileName;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Could not create evidence ZIP file.');
        }

        $addedFiles = 0;
        foreach ($attempt->violations->values() as $index => $violation) {
            $num = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $typeSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $violation->type);
            $prefix = "violation_{$num}_{$typeSlug}";

            if ($this->appendSnapshotToZip($zip, $violation, 'face', "{$prefix}_face.jpg")) {
                $addedFiles++;
            }
            if ($this->appendSnapshotToZip($zip, $violation, 'screen', "{$prefix}_screen.jpg")) {
                $addedFiles++;
            }
        }

        $summary = implode(PHP_EOL, [
            'Violation Evidence Package',
            '========================',
            'Student: ' . ($attempt->user->name ?? 'Unknown'),
            'Admission No: ' . ($attempt->user->admission_number ?? '-'),
            'Exam: ' . ($attempt->exam->title ?? '-'),
            'Class: ' . ($attempt->exam->class ?? '-'),
            'Subject: ' . ($attempt->exam->subject ?? '-'),
            'Terminated At: ' . ($attempt->submitted_at?->format('d M Y H:i:s') ?? '-'),
            'Reason: ' . ($attempt->terminated_reason ?? '-'),
            'Total Violations: ' . $attempt->violations->count(),
            'Screenshots Attached: ' . $addedFiles,
            '',
            'Generated: ' . now()->format('d M Y H:i:s'),
        ]);
        $zip->addFromString('summary.txt', $summary);
        $zip->close();

        if ($addedFiles === 0) {
            @unlink($zipPath);

            return back()->with('warning', 'No screenshots are available to attach for this student.');
        }

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }

    private function violationSnapshotUrl(object $violation, string $kind): string
    {
        if (!$this->violationSnapshotAvailable($violation, $kind)) {
            return '';
        }

        return route('admin.reports.exams.violations.snapshot', [
            'violation' => $violation->id,
            'kind' => $kind,
        ]);
    }

    private function violationSnapshotAvailable(object $violation, string $kind): bool
    {
        if (!in_array($kind, ['face', 'screen'], true)) {
            return false;
        }

        $column = $kind === 'face' ? 'face_snapshot_path' : 'screen_snapshot_path';
        $path = $violation->{$column} ?? null;

        return app(ExamViolationSnapshotService::class)->pathAvailable($path, $violation->snapshots_expire_at ?? null);
    }

    private function appendSnapshotToZip(\ZipArchive $zip, ExamViolation $violation, string $kind, string $entryName): bool
    {
        if (!$this->violationSnapshotAvailable($violation, $kind)) {
            return false;
        }

        $column = $kind === 'face' ? 'face_snapshot_path' : 'screen_snapshot_path';
        $path = $violation->{$column};

        if (! $path) {
            return false;
        }

        $contents = app(ExamViolationSnapshotService::class)->contentsForPath($path);
        if ($contents === null || $contents === '') {
            return false;
        }

        $zip->addFromString($entryName, $contents);

        return true;
    }

    public function exportViolationTerminations(Request $request)
    {
        $admin = auth('admin')->user();

        $attempts = $this->violationAttemptsQuery($admin->school_id, $request)
            ->with([
                'user',
                'exam',
                'violations' => fn ($q) => $q->orderByDesc('occurred_at')->limit(1),
            ])
            ->get();

        $fileName = 'violation_terminations_' . now()->format('Ymd') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function () use ($attempts) {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Case Reference',
                'Student Name',
                'Admission Number',
                'Email',
                'Exam',
                'Class',
                'Subject',
                'Violation Count',
                'Attempt Status',
                'Last Violation Type',
                'Termination Reason',
                'Terminated At',
                'Score',
                'IP Address',
                'Face Screenshot URL',
                'Screen Screenshot URL',
                'Audit URL',
                'Evidence ZIP URL',
            ]);

            foreach ($attempts as $attempt) {
                $lastViolation = $attempt->violations->first();
                fputcsv($file, [
                    ViolationReference::forAttemptCase($attempt),
                    $attempt->user->name ?? 'Unknown',
                    $attempt->user->admission_number ?? '-',
                    $attempt->user->email ?? '-',
                    $attempt->exam->title ?? '-',
                    $attempt->exam->class ?? '-',
                    $attempt->exam->subject ?? '-',
                    $attempt->violations_count,
                    ucfirst(str_replace('_', ' ', $attempt->status)),
                    $lastViolation ? ucfirst(str_replace('_', ' ', $lastViolation->type)) : '-',
                    $attempt->terminated_reason ?? '-',
                    $attempt->submitted_at?->format('d M Y H:i:s') ?? '-',
                    $attempt->score ?? 0,
                    $attempt->ip_address ?? '-',
                    $lastViolation ? $this->violationSnapshotUrl($lastViolation, 'face') : '',
                    $lastViolation ? $this->violationSnapshotUrl($lastViolation, 'screen') : '',
                    route('admin.reports.violation-terminations.detail', $attempt->id),
                    route('admin.reports.violation-terminations.evidence', $attempt->id),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function violationAttemptsQuery(int $schoolId, Request $request, ?string $forceStatusFilter = null)
    {
        $query = ExamAttempt::query()
            ->withCount('violations')
            ->whereHas('exam', fn ($q) => $q->where('school_id', $schoolId))
            ->whereHas('violations');

        $statusFilter = $forceStatusFilter ?? $request->input('status_filter', 'all');
        if ($statusFilter === 'eliminated') {
            $query->where('status', 'terminated')
                ->where(function ($q) {
                    $q->where('terminated_reason', 'like', '%Violation limit%')
                        ->orWhere('terminated_reason', 'like', '%violation limit%');
                });
        }

        if ($request->filled('reference')) {
            $reference = strtoupper(trim($request->reference));
            $attemptId = ViolationReference::parseAttemptId($reference);

            $query->where(function ($q) use ($reference, $attemptId) {
                if ($attemptId) {
                    $q->where('id', $attemptId);
                }

                $q->orWhereHas('violations', fn ($v) => $v->where('reference_no', 'like', "%{$reference}%"));

                if (!$attemptId && preg_match('/(\d{1,6})$/', $reference, $matches)) {
                    $q->orWhere('id', (int) ltrim($matches[1], '0'));
                }
            });
        }

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->exam_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });

                $attemptId = ViolationReference::parseAttemptId(strtoupper($search));
                if ($attemptId) {
                    $q->orWhere('id', $attemptId);
                }

                $q->orWhereHas('violations', fn ($v) => $v->where('reference_no', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('class')) {
            $query->whereHas('exam', fn ($q) => $q->where('class', $request->class));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('updated_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('updated_at', '<=', $request->date_to);
        }

        if ($request->filled('min_violations')) {
            $query->having('violations_count', '>=', max(1, (int) $request->min_violations));
        }

        if ($request->filled('violation_type')) {
            $type = $request->violation_type;
            $query->whereHas('violations', fn ($q) => $q->where('type', $type));
        }

        return $query->orderByDesc('updated_at');
    }
}
