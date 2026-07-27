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
}
