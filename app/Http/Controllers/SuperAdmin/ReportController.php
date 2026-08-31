<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\ExamViolation;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index()
    {
        return redirect()->route('superadmin.reports.analytics');
    }

    public function analytics()
    {
        $stats = [
            'total_schools' => School::query()->count(),
            'active_schools' => School::query()->where('status', 'active')->count(),
            'total_admins' => Admin::query()->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'total_students' => User::query()->where('role', 'student')->count(),
            'total_exams' => Exam::query()->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })->count(),
            'published_exams' => Exam::query()->where('status', 'published')->count(),
            'closed_exams' => Exam::query()->where('status', 'closed')->count(),
            'draft_exams' => Exam::query()->where('status', 'draft')->count(),
            'live_exams' => Exam::query()
                ->where('status', 'published')
                ->whereHas('schedule', function ($q) {
                    $q->where('start_at', '<=', now())->where('end_at', '>=', now());
                })->count(),
            'total_attempts' => ExamAttempt::query()->count(),
            'submitted_attempts' => ExamAttempt::query()->whereNotNull('submitted_at')->count(),
            'attempts_7d' => ExamAttempt::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'avg_score' => round((float) (ExamAttempt::query()->whereNotNull('score')->avg('score') ?? 0), 1),
            'violations' => ExamViolation::query()->count(),
            'olympiad_regs' => ExamRegistration::query()->count(),
            'olympiad_paid' => ExamRegistration::query()
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
                ->count(),
        ];

        $topSchools = School::query()
            ->withCount('attempts')
            ->orderByDesc('attempts_count')
            ->take(5)
            ->get();

        $recentExams = Exam::query()
            ->with('school')
            ->withCount('attempts')
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })
            ->latest()
            ->take(5)
            ->get();

        $attemptTrend = collect(range(6, 0, -1))->map(function (int $offset) {
            $day = now()->subDays($offset)->startOfDay();

            return [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'count' => ExamAttempt::query()
                    ->whereRaw('DATE(COALESCE(started_at, created_at)) = ?', [$day->toDateString()])
                    ->count(),
            ];
        });
        $trendPeak = max(1, (int) $attemptTrend->max('count'));

        $violationTypes = ExamViolation::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->take(6)
            ->get();

        return view('superadmin.reports.analytics', compact(
            'stats',
            'topSchools',
            'recentExams',
            'attemptTrend',
            'trendPeak',
            'violationTypes',
        ));
    }

    public function exams(Request $request)
    {
        $base = Exam::query()->where(function ($q) {
            $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
        });

        if ($request->filled('school_id')) {
            $base->where('school_id', $request->integer('school_id'));
        }
        if ($request->filled('status')) {
            $base->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $base->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('class', 'like', "%{$search}%");
            });
        }

        $summary = [
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
            'closed' => (clone $base)->where('status', 'closed')->count(),
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'attempts' => ExamAttempt::query()
                ->whereIn('exam_id', (clone $base)->select('exams.id'))
                ->count(),
        ];

        $exams = (clone $base)
            ->with('school')
            ->withCount('attempts')
            ->withAvg('attempts', 'score')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return view('superadmin.reports.exams', compact('exams', 'schools', 'summary'));
    }

    public function exportExams(Request $request): StreamedResponse
    {
        $query = Exam::query()
            ->with('school')
            ->withCount('attempts')
            ->withAvg('attempts', 'score')
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            });

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->integer('school_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('class', 'like', "%{$search}%");
            });
        }

        $rows = $query->latest()->get();

        return $this->csvDownload('exam-reports.csv', [
            'Exam', 'Class', 'Subject', 'Institution', 'Status', 'Attempts', 'Avg Score', 'Total Marks', 'Created At',
        ], $rows->map(fn (Exam $exam) => [
            $exam->title,
            $exam->class,
            $exam->subject,
            $exam->school->name ?? '',
            $exam->status,
            $exam->attempts_count,
            $exam->attempts_avg_score !== null ? round((float) $exam->attempts_avg_score, 1) : '',
            $exam->total_marks,
            optional($exam->created_at)->format('Y-m-d H:i'),
        ])->all());
    }

    public function violations(Request $request)
    {
        $query = ExamViolation::query()->with(['user', 'attempt.exam.institution']);

        if ($request->filled('school_id')) {
            $query->whereHas('attempt.exam', fn ($q) => $q->where('school_id', $request->integer('school_id')));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam', function ($eq) use ($search) {
                    $eq->where('title', 'like', "%{$search}%");
                })->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        $summary = [
            'total' => ExamViolation::query()->count(),
            'today' => ExamViolation::query()->whereDate('occurred_at', now()->toDateString())->count(),
            '7d' => ExamViolation::query()->where('occurred_at', '>=', now()->subDays(7))->count(),
            'types' => ExamViolation::query()->distinct('type')->count('type'),
        ];

        $types = ExamViolation::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->pluck('total', 'type');

        $violations = $query->latest('occurred_at')->paginate(20)->withQueryString();
        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return view('superadmin.reports.violations', compact('violations', 'schools', 'summary', 'types'));
    }

    public function exportViolations(Request $request): StreamedResponse
    {
        $query = ExamViolation::query()->with(['user', 'attempt.exam.institution']);

        if ($request->filled('school_id')) {
            $query->whereHas('attempt.exam', fn ($q) => $q->where('school_id', $request->integer('school_id')));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%");
                })->orWhereHas('attempt.exam', fn ($eq) => $eq->where('title', 'like', "%{$search}%"));
            });
        }

        $rows = $query->latest('occurred_at')->limit(5000)->get();

        return $this->csvDownload('violation-reports.csv', [
            'Student', 'Admission', 'Exam', 'Institution', 'Type', 'Reference', 'Occurred At', 'IP',
        ], $rows->map(fn (ExamViolation $v) => [
            $v->user->name ?? '',
            $v->user->admission_number ?? '',
            $v->attempt?->exam?->title ?? '',
            $v->attempt?->exam?->school?->name ?? '',
            $v->type,
            $v->reference_no,
            optional($v->occurred_at)->format('Y-m-d H:i:s'),
            $v->ip_address,
        ])->all());
    }

    public function institutions(Request $request)
    {
        $query = School::query()
            ->withCount(['admins', 'students', 'exams', 'attempts'])
            ->withAvg('attempts', 'score');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $summary = [
            'total' => School::query()->count(),
            'active' => School::query()->where('status', 'active')->count(),
            'students' => User::query()->where('role', 'student')->count(),
            'attempts' => ExamAttempt::query()->count(),
        ];

        $schools = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('superadmin.reports.schools', compact('schools', 'summary'));
    }

    public function exportSchools(Request $request): StreamedResponse
    {
        $query = School::query()
            ->withCount(['admins', 'students', 'exams', 'attempts'])
            ->withAvg('attempts', 'score');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $rows = $query->orderBy('name')->get();

        return $this->csvDownload('institution-reports.csv', [
            'Institution', 'Code', 'City', 'Status', 'Admins', 'Students', 'Exams', 'Attempts', 'Avg Score', 'Joined',
        ], $rows->map(fn (School $school) => [
            $school->name,
            $school->code,
            $school->city,
            $school->status,
            $school->admins_count,
            $school->students_count,
            $school->exams_count,
            $school->attempts_count,
            $school->attempts_avg_score !== null ? round((float) $school->attempts_avg_score, 1) : '',
            optional($school->created_at)->format('Y-m-d'),
        ])->all());
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function csvDownload(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
