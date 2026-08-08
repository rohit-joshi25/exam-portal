<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Services\MediaAssetClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViolationEvidenceController extends Controller
{
    public function __construct(
        private readonly MediaAssetClient $media,
    ) {}

    public function snapshot(Request $request, int $violationId, string $kind): Response
    {
        if (! in_array($kind, ['face', 'screen'], true)) {
            abort(404);
        }

        $admin = $this->adminOrFail($request);
        $column = $kind === 'face' ? 'face_snapshot_path' : 'screen_snapshot_path';

        $violation = ExamViolation::query()
            ->join('exam_attempts', 'exam_violations.attempt_id', '=', 'exam_attempts.id')
            ->join('exams', 'exam_attempts.exam_id', '=', 'exams.id')
            ->where('exam_violations.id', $violationId)
            ->where('exams.school_id', $admin->school_id)
            ->select('exam_violations.*', 'exams.school_id as school_id')
            ->first();

        if (! $violation) {
            abort(404);
        }

        if ($violation->snapshots_expire_at && now()->greaterThan($violation->snapshots_expire_at)) {
            abort(410, 'Snapshot expired');
        }

        $path = $violation->{$column} ?? null;
        if (! is_string($path) || $path === '') {
            abort(404);
        }

        try {
            $result = $this->media->fetchByKey($path, (int) ($violation->school_id ?? $admin->school_id));
        } catch (RuntimeException $e) {
            abort(503, $e->getMessage());
        }

        if (($result['status'] ?? 500) >= 400) {
            abort(($result['status'] ?? 404) === 410 ? 410 : 404, 'Snapshot not found.');
        }

        return response($result['body'], 200, [
            'Content-Type' => $result['content_type'] ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function terminations(Request $request): JsonResponse
    {
        $admin = $this->adminOrFail($request);
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $query = ExamAttempt::query()
            ->with([
                'user:id,name,email,admission_number',
                'exam:id,title,class,subject,school_id',
                'violations' => fn ($q) => $q->orderByDesc('occurred_at')->limit(1),
            ])
            ->withCount('violations')
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations');

        if ($request->string('status_filter')->toString() === 'eliminated') {
            $query->where('status', 'terminated')
                ->where(function ($q) {
                    $q->where('terminated_reason', 'like', '%violation%');
                });
        }
        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('violations', fn ($v) => $v->where('reference_no', 'like', "%{$search}%"));
            });
        }

        $attempts = $query->orderByDesc('updated_at')->paginate($perPage);
        $exams = Exam::query()
            ->where('school_id', $admin->school_id)
            ->orderBy('title')
            ->get(['id', 'title', 'class']);

        $statsBase = ExamAttempt::query()
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations');

        return response()->json([
            'success' => true,
            'attempts' => collect($attempts->items())->map(function (ExamAttempt $a) {
                $last = $a->violations->first();

                return [
                    'id' => $a->id,
                    'status' => $a->status,
                    'score' => $a->score,
                    'terminated_reason' => $a->terminated_reason,
                    'updated_at' => optional($a->updated_at)?->toIso8601String(),
                    'violations_count' => $a->violations_count,
                    'user' => $a->user ? [
                        'id' => $a->user->id,
                        'name' => $a->user->name,
                        'email' => $a->user->email,
                        'admission_number' => $a->user->admission_number,
                    ] : null,
                    'exam' => $a->exam ? [
                        'id' => $a->exam->id,
                        'title' => $a->exam->title,
                        'class' => $a->exam->class,
                        'subject' => $a->exam->subject,
                    ] : null,
                    'violations' => $last ? [[
                        'id' => $last->id,
                        'type' => $last->type,
                        'face_snapshot_path' => $last->face_snapshot_path,
                        'screen_snapshot_path' => $last->screen_snapshot_path,
                        'occurred_at' => optional($last->occurred_at)?->toIso8601String(),
                    ]] : [],
                ];
            })->all(),
            'exams' => $exams,
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'eliminated' => (clone $statsBase)->where('status', 'terminated')
                    ->where('terminated_reason', 'like', '%violation%')->count(),
                'this_month' => (clone $statsBase)->where('updated_at', '>=', now()->startOfMonth())->count(),
                'unique_exams' => (clone $statsBase)->distinct('exam_id')->count('exam_id'),
            ],
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function terminationDetail(Request $request, int $attemptId): JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $attempt = ExamAttempt::query()
            ->with([
                'user:id,name,email,admission_number',
                'exam:id,title,class,subject,school_id',
                'violations' => fn ($q) => $q->orderByDesc('occurred_at'),
            ])
            ->withCount('violations')
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations')
            ->findOrFail($attemptId);

        $isEliminated = $attempt->status === 'terminated'
            && str_contains(strtolower((string) ($attempt->terminated_reason ?? '')), 'violation');

        $evidenceItems = $attempt->violations->map(function (ExamViolation $violation) {
            $face = filled($violation->face_snapshot_path);
            $screen = filled($violation->screen_snapshot_path);
            $expired = $violation->snapshots_expire_at && now()->greaterThan($violation->snapshots_expire_at);

            return [
                'violation' => [
                    'id' => $violation->id,
                    'type' => $violation->type,
                    'reference_no' => $violation->reference_no,
                    'occurred_at' => optional($violation->occurred_at)?->toIso8601String(),
                    'face_snapshot_path' => $violation->face_snapshot_path,
                    'screen_snapshot_path' => $violation->screen_snapshot_path,
                    'snapshots_expire_at' => optional($violation->snapshots_expire_at)?->toIso8601String(),
                ],
                'face_available' => $face && ! $expired,
                'screen_available' => $screen && ! $expired,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'score' => $attempt->score,
                'terminated_reason' => $attempt->terminated_reason,
                'submitted_at' => optional($attempt->submitted_at)?->toIso8601String(),
                'violations_count' => $attempt->violations_count,
                'user' => $attempt->user,
                'exam' => $attempt->exam,
            ],
            'is_eliminated' => $isEliminated,
            'evidence_items' => $evidenceItems,
            'has_any_snapshots' => collect($evidenceItems)->contains(
                fn ($item) => ($item['face_available'] ?? false) || ($item['screen_available'] ?? false)
            ),
        ]);
    }

    public function evidenceZip(Request $request, int $attemptId): StreamedResponse|JsonResponse
    {
        $admin = $this->adminOrFail($request);

        $attempt = ExamAttempt::query()
            ->with([
                'user:id,name,admission_number',
                'exam:id,title,class,subject,school_id',
                'violations' => fn ($q) => $q->orderBy('occurred_at'),
            ])
            ->whereHas('exam', fn ($q) => $q->where('school_id', $admin->school_id))
            ->whereHas('violations')
            ->findOrFail($attemptId);

        if (! class_exists(\ZipArchive::class)) {
            return response()->json(['success' => false, 'message' => 'ZIP support is not available.'], 500);
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $safeAdmission = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $attempt->user->admission_number ?? (string) $attempt->id);
        $zipFileName = 'violation_evidence_'.$safeAdmission.'_'.now()->format('YmdHis').'.zip';
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$zipFileName;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(['success' => false, 'message' => 'Could not create evidence ZIP file.'], 500);
        }

        $addedFiles = 0;
        $schoolId = (int) ($attempt->exam->school_id ?? $admin->school_id);
        foreach ($attempt->violations->values() as $index => $violation) {
            if ($violation->snapshots_expire_at && now()->greaterThan($violation->snapshots_expire_at)) {
                continue;
            }
            $num = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $typeSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) $violation->type);
            $prefix = "violation_{$num}_{$typeSlug}";

            foreach (['face' => $violation->face_snapshot_path, 'screen' => $violation->screen_snapshot_path] as $kind => $path) {
                if (! is_string($path) || $path === '') {
                    continue;
                }
                try {
                    $result = $this->media->fetchByKey($path, $schoolId);
                } catch (RuntimeException) {
                    continue;
                }
                if (($result['status'] ?? 500) >= 400 || ($result['body'] ?? '') === '') {
                    continue;
                }
                $zip->addFromString("{$prefix}_{$kind}.jpg", $result['body']);
                $addedFiles++;
            }
        }

        $summary = implode(PHP_EOL, [
            'Violation Evidence Package',
            'Student: '.($attempt->user->name ?? 'Unknown'),
            'Admission No: '.($attempt->user->admission_number ?? '-'),
            'Exam: '.($attempt->exam->title ?? '-'),
            'Total Violations: '.$attempt->violations->count(),
            'Screenshots Attached: '.$addedFiles,
            'Generated: '.now()->format('d M Y H:i:s'),
        ]);
        $zip->addFromString('summary.txt', $summary);
        $zip->close();

        if ($addedFiles === 0) {
            @unlink($zipPath);

            return response()->json([
                'success' => false,
                'message' => 'No screenshots are available to attach for this student.',
            ], 404);
        }

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }

    private function adminOrFail(Request $request): Admin
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            abort(403, 'School context required.');
        }

        return $admin;
    }
}
