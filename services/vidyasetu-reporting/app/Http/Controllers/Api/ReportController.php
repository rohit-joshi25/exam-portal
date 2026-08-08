<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function superAdminAnalytics(): JsonResponse
    {
        $stats = [
            'total_schools' => School::query()->count(),
            'total_admins' => Admin::query()->count(),
            'total_students' => User::query()->count(),
            'total_exams' => Exam::query()->count(),
            'live_exams' => Exam::query()
                ->where('status', 'published')
                ->whereHas('schedule', function ($q) {
                    $q->where('start_at', '<=', now())->where('end_at', '>=', now());
                })
                ->count(),
            'total_attempts' => ExamAttempt::query()->count(),
            'avg_score' => (float) (ExamAttempt::query()->avg('score') ?? 0),
        ];

        $topSchools = School::query()
            ->withCount('attempts')
            ->orderByDesc('attempts_count')
            ->take(5)
            ->get(['id', 'name'])
            ->map(fn (School $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'attempts_count' => $s->attempts_count,
            ])
            ->all();

        $recentExams = Exam::query()
            ->with('school:id,name')
            ->withCount('attempts')
            ->latest()
            ->take(5)
            ->get(['id', 'title', 'school_id', 'status', 'created_at'])
            ->map(fn (Exam $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'status' => $e->status,
                'school' => $e->school ? (object) ['id' => $e->school->id, 'name' => $e->school->name] : null,
                'attempts_count' => $e->attempts_count,
                'created_at' => optional($e->created_at)?->toIso8601String(),
            ])
            ->all();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'top_schools' => $topSchools,
            'recent_exams' => $recentExams,
        ]);
    }

    public function superAdminExams(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $query = Exam::query()->with(['school:id,name', 'schedule'])->withCount('attempts');

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->integer('school_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $exams = $query->latest()->paginate($perPage);
        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'exams' => collect($exams->items())->map(fn (Exam $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'status' => $e->status,
                'exam_type' => $e->exam_type,
                'total_marks' => $e->total_marks,
                'school_id' => $e->school_id,
                'school' => $e->school ? ['id' => $e->school->id, 'name' => $e->school->name] : null,
                'attempts_count' => $e->attempts_count,
                'created_at' => optional($e->created_at)?->toIso8601String(),
            ])->all(),
            'schools' => $schools,
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function superAdminViolations(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $violations = \Illuminate\Support\Facades\DB::table('exam_violations')
            ->join('exam_attempts', 'exam_violations.attempt_id', '=', 'exam_attempts.id')
            ->join('exams', 'exam_attempts.exam_id', '=', 'exams.id')
            ->join('users', 'exam_violations.user_id', '=', 'users.id')
            ->leftJoin('schools', 'exams.school_id', '=', 'schools.id')
            ->when($request->filled('school_id'), function ($query) use ($request) {
                $query->where('exams.school_id', $request->integer('school_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function ($inner) use ($search) {
                    $inner->where('exam_violations.reference_no', 'like', "%{$search}%")
                        ->orWhere('users.name', 'like', "%{$search}%")
                        ->orWhere('users.admission_number', 'like', "%{$search}%")
                        ->orWhere('exams.title', 'like', "%{$search}%");
                });
            })
            ->select(
                'exam_violations.*',
                'users.name as student_name',
                'users.admission_number',
                'users.email',
                'exams.id as exam_id',
                'exams.title as exam_title',
                'exams.school_id',
                'schools.name as school_name'
            )
            ->orderByDesc('exam_violations.created_at')
            ->paginate($perPage);

        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'violations' => collect($violations->items())->map(fn ($row) => [
                'id' => $row->id,
                'attempt_id' => $row->attempt_id,
                'user_id' => $row->user_id,
                'type' => $row->type,
                'reference_no' => $row->reference_no,
                'occurred_at' => $row->occurred_at,
                'ip_address' => $row->ip_address,
                'face_snapshot_path' => $row->face_snapshot_path,
                'screen_snapshot_path' => $row->screen_snapshot_path,
                'student_name' => $row->student_name,
                'admission_number' => $row->admission_number,
                'email' => $row->email,
                'exam_id' => $row->exam_id,
                'exam_title' => $row->exam_title,
                'school_id' => $row->school_id,
                'school_name' => $row->school_name,
                'created_at' => $row->created_at,
            ])->all(),
            'schools' => $schools,
            'meta' => [
                'current_page' => $violations->currentPage(),
                'last_page' => $violations->lastPage(),
                'per_page' => $violations->perPage(),
                'total' => $violations->total(),
            ],
        ]);
    }

    public function superAdminSchools(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $schools = School::query()
            ->withCount(['admins', 'students', 'exams', 'attempts'])
            ->withAvg('attempts', 'score')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'schools' => collect($schools->items())->map(fn (School $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code ?? null,
                'city' => $s->city ?? null,
                'status' => $s->status ?? null,
                'created_at' => optional($s->created_at)?->toIso8601String(),
                'admins_count' => $s->admins_count,
                'students_count' => $s->students_count,
                'exams_count' => $s->exams_count,
                'attempts_count' => $s->attempts_count,
                'attempts_avg_score' => (float) ($s->attempts_avg_score ?? 0),
            ])->all(),
            'meta' => [
                'current_page' => $schools->currentPage(),
                'last_page' => $schools->lastPage(),
                'per_page' => $schools->perPage(),
                'total' => $schools->total(),
            ],
        ]);
    }

    public function adminAnalytics(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        $schoolId = (int) $admin->school_id;
        $examIds = Exam::query()->where('school_id', $schoolId)->pluck('id');

        $subjectPerformance = \Illuminate\Support\Facades\DB::table('exams')
            ->join('exam_attempts', 'exams.id', '=', 'exam_attempts.exam_id')
            ->where('exams.school_id', $schoolId)
            ->where('exams.total_marks', '>', 0)
            ->select(
                'exams.subject',
                \Illuminate\Support\Facades\DB::raw('AVG(exam_attempts.score / exams.total_marks * 100) as average_percentage')
            )
            ->groupBy('exams.subject')
            ->orderByDesc('average_percentage')
            ->limit(10)
            ->get();

        $classPerformance = \Illuminate\Support\Facades\DB::table('exams')
            ->join('exam_attempts', 'exams.id', '=', 'exam_attempts.exam_id')
            ->where('exams.school_id', $schoolId)
            ->where('exams.total_marks', '>', 0)
            ->select(
                'exams.class',
                \Illuminate\Support\Facades\DB::raw('AVG(exam_attempts.score / exams.total_marks * 100) as average_percentage')
            )
            ->groupBy('exams.class')
            ->orderBy('exams.class')
            ->get();

        return response()->json([
            'success' => true,
            'total_exams' => $examIds->count(),
            'total_attempts' => ExamAttempt::query()->whereIn('exam_id', $examIds)->count(),
            'overall_avg_score' => ExamAttempt::query()->whereIn('exam_id', $examIds)->avg('score'),
            'total_students' => User::query()->where('school_id', $schoolId)->where('role', 'student')->count(),
            'subject_performance' => $subjectPerformance,
            'class_performance' => $classPerformance,
        ]);
    }

    public function adminExams(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        $perPage = min(100, max(1, (int) $request->integer('per_page', 15)));
        $query = Exam::query()
            ->where('school_id', $admin->school_id)
            ->with('schedule')
            ->withCount('attempts');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }

        $exams = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'exams' => collect($exams->items())->map(fn (Exam $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'status' => $e->status,
                'class' => $e->class,
                'subject' => $e->subject,
                'exam_type' => $e->exam_type,
                'attempts_count' => $e->attempts_count,
                'schedule' => $e->schedule ? [
                    'start_at' => optional($e->schedule->start_at)?->toIso8601String(),
                    'end_at' => optional($e->schedule->end_at)?->toIso8601String(),
                ] : null,
                'created_at' => optional($e->created_at)?->toIso8601String(),
            ])->all(),
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function adminExamDetail(Request $request, int $id): JsonResponse
    {
        $exam = $this->adminExamOrFail($request, $id);
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with('user:id,name,admission_number,grade,email')
            ->latest()
            ->paginate($perPage);

        $rankedAttempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with('user:id,name,admission_number,grade,email')
            ->whereNotNull('submitted_at')
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        $passMarks = is_numeric($exam->pass_marks) ? (float) $exam->pass_marks : null;
        $attemptBase = ExamAttempt::query()->where('exam_id', $exam->id);

        return response()->json([
            'success' => true,
            'exam' => $this->serializeExam($exam),
            'attempts' => collect($attempts->items())->map(fn (ExamAttempt $a) => $this->serializeAttempt($a))->all(),
            'ranked_attempts' => $rankedAttempts->map(fn (ExamAttempt $a) => $this->serializeAttempt($a))->all(),
            'stats' => [
                'total_attempts' => (clone $attemptBase)->count(),
                'avg_score' => (float) ((clone $attemptBase)->avg('score') ?? 0),
                'max_score' => (float) ((clone $attemptBase)->max('score') ?? 0),
                'min_score' => (float) ((clone $attemptBase)->min('score') ?? 0),
                'passed' => $passMarks !== null
                    ? (clone $attemptBase)->where('score', '>=', $passMarks)->count()
                    : 0,
            ],
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function adminExamDetailExport(Request $request, int $id): StreamedResponse
    {
        $exam = $this->adminExamOrFail($request, $id);

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with('user:id,name,admission_number,grade,email')
            ->latest()
            ->get();

        $rankedAttempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with('user:id,name,admission_number,grade,email')
            ->whereNotNull('submitted_at')
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        $rankingMeta = $this->buildRankingMeta($rankedAttempts, (float) ($exam->total_marks ?? 0));
        $fileName = 'exam_report_'.$exam->id.'_'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($attempts, $exam, $rankingMeta) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Student Name',
                'Admission Number',
                'Level',
                'Overall Position',
                'Level Position',
                'Status',
                'Score',
                'Total Marks',
                'Percentage',
                'Submitted At',
            ]);

            foreach ($attempts as $attempt) {
                $percentage = ($exam->total_marks ?? 0) > 0
                    ? (($attempt->score ?? 0) / $exam->total_marks) * 100
                    : 0;
                $attemptRank = $rankingMeta['attemptRanks'][$attempt->id] ?? null;
                fputcsv($file, [
                    $attempt->user->name ?? 'Unknown Student',
                    $attempt->user->admission_number ?? '-',
                    $attemptRank['level'] ?? ($attempt->user->grade ?? 'Unassigned'),
                    $attemptRank['overall_rank'] ?? '-',
                    $attemptRank['level_rank'] ?? '-',
                    ucfirst(str_replace('_', ' ', (string) $attempt->status)),
                    $attempt->score ?? 0,
                    $exam->total_marks,
                    round($percentage, 2).'%',
                    optional($attempt->updated_at)?->format('d M Y H:i') ?? '',
                ]);
            }

            fclose($file);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    public function adminExamViolations(Request $request, int $id): JsonResponse
    {
        $exam = $this->adminExamOrFail($request, $id);
        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        $violations = \Illuminate\Support\Facades\DB::table('exam_violations')
            ->join('exam_attempts', 'exam_violations.attempt_id', '=', 'exam_attempts.id')
            ->join('users', 'exam_violations.user_id', '=', 'users.id')
            ->where('exam_attempts.exam_id', $exam->id)
            ->when($request->filled('reference'), function ($query) use ($request) {
                $reference = strtoupper(trim($request->string('reference')->toString()));
                $query->where('exam_violations.reference_no', 'like', "%{$reference}%");
            })
            ->select(
                'exam_violations.*',
                'users.name as student_name',
                'users.admission_number',
                'users.email'
            )
            ->orderByDesc('exam_violations.created_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'exam' => $this->serializeExam($exam),
            'violations' => collect($violations->items())->map(fn ($row) => [
                'id' => $row->id,
                'attempt_id' => $row->attempt_id,
                'user_id' => $row->user_id,
                'type' => $row->type,
                'reference_no' => $row->reference_no,
                'occurred_at' => $row->occurred_at,
                'ip_address' => $row->ip_address,
                'face_snapshot_path' => $row->face_snapshot_path,
                'screen_snapshot_path' => $row->screen_snapshot_path,
                'student_name' => $row->student_name,
                'admission_number' => $row->admission_number,
                'email' => $row->email,
                'created_at' => $row->created_at,
            ])->all(),
            'meta' => [
                'current_page' => $violations->currentPage(),
                'last_page' => $violations->lastPage(),
                'per_page' => $violations->perPage(),
                'total' => $violations->total(),
            ],
        ]);
    }

    public function adminExamViolationsExport(Request $request, int $id): StreamedResponse
    {
        $exam = $this->adminExamOrFail($request, $id);

        $violations = \Illuminate\Support\Facades\DB::table('exam_violations')
            ->join('exam_attempts', 'exam_violations.attempt_id', '=', 'exam_attempts.id')
            ->join('users', 'exam_violations.user_id', '=', 'users.id')
            ->where('exam_attempts.exam_id', $exam->id)
            ->select(
                'exam_violations.*',
                'users.name as student_name',
                'users.admission_number',
                'users.email'
            )
            ->orderByDesc('exam_violations.created_at')
            ->get();

        $fileName = 'exam_violations_'.$exam->id.'_'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($violations) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Reference',
                'Student Name',
                'Admission Number',
                'Email',
                'Type',
                'Occurred At',
                'IP Address',
            ]);

            foreach ($violations as $violation) {
                fputcsv($file, [
                    $violation->reference_no ?? '',
                    $violation->student_name ?? '',
                    $violation->admission_number ?? '',
                    $violation->email ?? '',
                    $violation->type ?? '',
                    $violation->occurred_at ?? '',
                    $violation->ip_address ?? '',
                ]);
            }

            fclose($file);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    private function adminExamOrFail(Request $request, int $id): Exam
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            abort(403, 'School context required.');
        }

        return Exam::query()
            ->where('school_id', $admin->school_id)
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeExam(Exam $exam): array
    {
        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'class' => $exam->class,
            'subject' => $exam->subject,
            'total_marks' => $exam->total_marks,
            'pass_marks' => $exam->pass_marks,
            'status' => $exam->status,
            'school_id' => $exam->school_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAttempt(ExamAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'exam_id' => $attempt->exam_id,
            'user_id' => $attempt->user_id,
            'status' => $attempt->status,
            'score' => $attempt->score,
            'started_at' => optional($attempt->started_at)?->toIso8601String(),
            'submitted_at' => optional($attempt->submitted_at)?->toIso8601String(),
            'updated_at' => optional($attempt->updated_at)?->toIso8601String(),
            'user' => $attempt->user ? [
                'id' => $attempt->user->id,
                'name' => $attempt->user->name,
                'admission_number' => $attempt->user->admission_number,
                'grade' => $attempt->user->grade,
                'email' => $attempt->user->email,
            ] : null,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ExamAttempt>  $rankedAttempts
     * @return array{attemptRanks: array<int, array<string, mixed>>, levelGroups: \Illuminate\Support\Collection, overallTopper: ?array<string, mixed>, rankedCount: int}
     */
    private function buildRankingMeta($rankedAttempts, float $totalMarks): array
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
}
