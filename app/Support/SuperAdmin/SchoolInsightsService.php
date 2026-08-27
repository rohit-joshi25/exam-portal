<?php

namespace App\Support\SuperAdmin;

use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\ExamViolation;
use App\Models\School;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SchoolInsightsService
{
    public const PAID_STATUSES = [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID];

    /**
     * @return array<string, mixed>
     */
    public function school360(School $school): array
    {
        $school->load(['admins' => fn ($q) => $q->where('role', 'school_admin')->orderBy('id')]);
        $admin = $school->admins->first();

        $metrics = $this->rawMetricsForSchool($school->id);
        $health = $this->computeHealthScore($metrics);

        $staffByRole = Admin::query()
            ->where('school_id', $school->id)
            ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $exams = Exam::query()
            ->where('school_id', $school->id)
            ->withCount('attempts')
            ->withAvg('attempts', 'score')
            ->latest()
            ->take(15)
            ->get(['id', 'title', 'status', 'class', 'subject', 'exam_type', 'total_marks', 'created_at']);

        $students = User::query()
            ->where('school_id', $school->id)
            ->where('role', 'student')
            ->latest()
            ->take(12)
            ->get(['id', 'name', 'admission_number', 'email', 'grade', 'created_at']);

        $staff = Admin::query()
            ->where('school_id', $school->id)
            ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])
            ->orderByRaw("FIELD(role, 'school_admin', 'sub_admin', 'invigilator', 'staff')")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'status', 'created_at']);

        $noSlotRegs = ExamRegistration::query()
            ->with(['exam:id,title', 'user:id,name,admission_number'])
            ->whereHas('exam', fn ($q) => $q->where('school_id', $school->id))
            ->whereIn('payment_status', self::PAID_STATUSES)
            ->whereNull('exam_slot_id')
            ->latest()
            ->take(20)
            ->get();

        $recentViolations = ExamViolation::query()
            ->with(['user:id,name,admission_number', 'attempt.exam:id,title'])
            ->whereHas('attempt', fn ($q) => $q->where('school_id', $school->id))
            ->latest('occurred_at')
            ->take(15)
            ->get();

        $openTickets = DB::table('support_tickets')
            ->where('school_id', $school->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $attemptTrend = collect(range(6, 0, -1))->map(function (int $offset) use ($school) {
            $day = now()->subDays($offset)->startOfDay();

            return [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'count' => ExamAttempt::query()
                    ->where('school_id', $school->id)
                    ->whereRaw('DATE(COALESCE(started_at, created_at)) = ?', [$day->toDateString()])
                    ->count(),
            ];
        });
        $trendPeak = max(1, (int) $attemptTrend->max('count'));

        $olympiadFunnel = $this->olympiadFunnelForSchool($school->id);
        $revenueTotal = (float) ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->where('exams.school_id', $school->id)
            ->whereIn('exam_registrations.payment_status', self::PAID_STATUSES)
            ->sum('exam_registrations.amount');

        $examUsage = $this->schoolExamUsage($school->id);

        return compact(
            'school',
            'admin',
            'metrics',
            'health',
            'staffByRole',
            'exams',
            'students',
            'staff',
            'noSlotRegs',
            'recentViolations',
            'openTickets',
            'attemptTrend',
            'trendPeak',
            'olympiadFunnel',
            'revenueTotal',
            'examUsage',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function platformOlympiad(): array
    {
        $paidStatuses = self::PAID_STATUSES;

        $summary = [
            'total_regs' => ExamRegistration::query()->count(),
            'paid_regs' => ExamRegistration::query()->whereIn('payment_status', $paidStatuses)->count(),
            'pending_regs' => ExamRegistration::query()
                ->whereIn('payment_status', [ExamRegistration::PAYMENT_PENDING, ExamRegistration::PAYMENT_FAILED])
                ->count(),
            'refunded_regs' => ExamRegistration::query()->where('payment_status', ExamRegistration::PAYMENT_REFUNDED)->count(),
            'slotted' => ExamRegistration::query()->whereNotNull('exam_slot_id')->count(),
            'paid_no_slot' => ExamRegistration::query()
                ->whereIn('payment_status', $paidStatuses)
                ->whereNull('exam_slot_id')
                ->count(),
            'revenue_total' => (float) ExamRegistration::query()
                ->whereIn('payment_status', $paidStatuses)
                ->sum('amount'),
            'revenue_30d' => (float) ExamRegistration::query()
                ->whereIn('payment_status', $paidStatuses)
                ->where('paid_at', '>=', now()->subDays(30))
                ->sum('amount'),
            'admin_paid' => ExamRegistration::query()->where('payment_status', ExamRegistration::PAYMENT_ADMIN_PAID)->count(),
            'self_paid' => ExamRegistration::query()->where('payment_status', ExamRegistration::PAYMENT_PAID)->count(),
        ];

        $attemptedRegs = ExamRegistration::query()
            ->whereIn('payment_status', $paidStatuses)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('exam_attempts')
                    ->whereColumn('exam_attempts.exam_id', 'exam_registrations.exam_id')
                    ->whereColumn('exam_attempts.user_id', 'exam_registrations.user_id');
            })
            ->count();

        $funnel = [
            ['step' => 'Registrations', 'count' => $summary['total_regs']],
            ['step' => 'Paid', 'count' => $summary['paid_regs']],
            ['step' => 'Slot assigned', 'count' => $summary['slotted']],
            ['step' => 'Exam attempted', 'count' => $attemptedRegs],
        ];
        $funnelBase = max(1, $summary['total_regs']);
        $funnel = collect($funnel)->map(fn (array $row) => array_merge($row, [
            'pct' => round(($row['count'] / $funnelBase) * 100, 1),
        ]))->all();

        $bySchool = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->join('schools', 'schools.id', '=', 'exams.school_id')
            ->selectRaw('schools.id as school_id')
            ->selectRaw('schools.name as school_name')
            ->selectRaw('schools.code as school_code')
            ->selectRaw('COUNT(*) as regs_count')
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') THEN 1 ELSE 0 END) as paid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') THEN exam_registrations.amount ELSE 0 END) as revenue")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') AND exam_registrations.exam_slot_id IS NULL THEN 1 ELSE 0 END) as paid_no_slot")
            ->groupBy('schools.id', 'schools.name', 'schools.code')
            ->orderByDesc('revenue')
            ->take(25)
            ->get();

        $byGateway = ExamRegistration::query()
            ->whereIn('payment_status', $paidStatuses)
            ->whereNotNull('payment_gateway')
            ->selectRaw('payment_gateway, COUNT(*) as total, SUM(amount) as revenue')
            ->groupBy('payment_gateway')
            ->orderByDesc('revenue')
            ->get();

        $monthlyRevenue = collect(range(5, 0, -1))->map(function (int $offset) use ($paidStatuses) {
            $start = now()->subMonths($offset)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'label' => $start->format('M Y'),
                'revenue' => (float) ExamRegistration::query()
                    ->whereIn('payment_status', $paidStatuses)
                    ->whereBetween('paid_at', [$start, $end])
                    ->sum('amount'),
                'paid_count' => ExamRegistration::query()
                    ->whereIn('payment_status', $paidStatuses)
                    ->whereBetween('paid_at', [$start, $end])
                    ->count(),
            ];
        });
        $revenuePeak = max(1.0, (float) $monthlyRevenue->max('revenue'));

        return compact('summary', 'funnel', 'bySchool', 'byGateway', 'monthlyRevenue', 'revenuePeak', 'attemptedRegs');
    }

    /**
     * @return array<string, mixed>
     */
    public function platformHealth(): array
    {
        $rows = $this->buildHealthRowsForAllSchools();

        $atRisk = $rows->filter(fn (array $row) => $row['score'] < 60 || $row['flags_count'] >= 3)
            ->sortBy('score')
            ->values();

        $healthy = $rows->filter(fn (array $row) => $row['score'] >= 80)->count();
        $watch = $rows->filter(fn (array $row) => $row['score'] >= 60 && $row['score'] < 80)->count();
        $critical = $rows->filter(fn (array $row) => $row['score'] < 60)->count();

        $platformSummary = [
            'avg_score' => $rows->isEmpty() ? 0 : (int) round($rows->avg('score')),
            'healthy' => $healthy,
            'watch' => $watch,
            'critical' => $critical,
            'at_risk_count' => $atRisk->count(),
        ];

        return compact('rows', 'atRisk', 'platformSummary');
    }

    /**
     * @return array<string, mixed>
     */
    public function platformIntegrity(): array
    {
        $totalAttempts = ExamAttempt::query()->count();
        $totalViolations = ExamViolation::query()->count();

        $summary = [
            'total' => $totalViolations,
            'today' => ExamViolation::query()->whereDate('occurred_at', now()->toDateString())->count(),
            '7d' => ExamViolation::query()->where('occurred_at', '>=', now()->subDays(7))->count(),
            'attempts' => $totalAttempts,
            'rate' => $totalAttempts > 0 ? round(($totalViolations / $totalAttempts) * 100, 2) : 0.0,
            'terminations' => ExamAttempt::query()->where('status', 'terminated')->count(),
        ];

        $byType = ExamViolation::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();

        $typePeak = max(1, (int) $byType->max('total'));

        $bySchool = ExamViolation::query()
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_violations.attempt_id')
            ->join('schools', 'schools.id', '=', 'exam_attempts.school_id')
            ->selectRaw('schools.id as school_id')
            ->selectRaw('schools.name as school_name')
            ->selectRaw('schools.code as school_code')
            ->selectRaw('COUNT(*) as violations_count')
            ->groupBy('schools.id', 'schools.name', 'schools.code')
            ->orderByDesc('violations_count')
            ->take(25)
            ->get()
            ->map(function ($row) {
                $attempts = ExamAttempt::query()->where('school_id', $row->school_id)->count();

                return (object) [
                    'school_id' => $row->school_id,
                    'school_name' => $row->school_name,
                    'school_code' => $row->school_code,
                    'violations_count' => (int) $row->violations_count,
                    'attempts_count' => $attempts,
                    'rate' => $attempts > 0 ? round(((int) $row->violations_count / $attempts) * 100, 2) : 0.0,
                ];
            });

        $trend = collect(range(6, 0, -1))->map(function (int $offset) {
            $day = now()->subDays($offset)->startOfDay();

            return [
                'label' => $day->format('D'),
                'date' => $day->format('d M'),
                'count' => ExamViolation::query()
                    ->whereDate('occurred_at', $day->toDateString())
                    ->count(),
            ];
        });
        $trendPeak = max(1, (int) $trend->max('count'));

        $recent = ExamViolation::query()
            ->with(['user:id,name,admission_number', 'attempt.exam:id,title,school_id', 'attempt.exam.school:id,name'])
            ->latest('occurred_at')
            ->take(20)
            ->get();

        return compact('summary', 'byType', 'typePeak', 'bySchool', 'trend', 'trendPeak', 'recent');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function buildHealthRowsForAllSchools(): Collection
    {
        $schools = School::query()->orderBy('name')->get(['id', 'name', 'code', 'status', 'city', 'is_active']);

        if ($schools->isEmpty()) {
            return collect();
        }

        $ids = $schools->pluck('id');

        $students = User::query()->where('role', 'student')->whereIn('school_id', $ids)
            ->selectRaw('school_id, COUNT(*) as c')->groupBy('school_id')->pluck('c', 'school_id');

        $schoolAdmins = Admin::query()->where('role', 'school_admin')->whereIn('school_id', $ids)
            ->selectRaw('school_id, COUNT(*) as c')->groupBy('school_id')->pluck('c', 'school_id');

        $publishedExams = Exam::query()->where('status', 'published')->whereIn('school_id', $ids)
            ->selectRaw('school_id, COUNT(*) as c')->groupBy('school_id')->pluck('c', 'school_id');

        $attempts = ExamAttempt::query()->whereIn('school_id', $ids)
            ->selectRaw('school_id, COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN submitted_at IS NOT NULL THEN 1 ELSE 0 END) as submitted')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as last_30d', [now()->subDays(30)])
            ->groupBy('school_id')
            ->get()
            ->keyBy('school_id');

        $violations = ExamViolation::query()
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_violations.attempt_id')
            ->whereIn('exam_attempts.school_id', $ids)
            ->selectRaw('exam_attempts.school_id as school_id, COUNT(*) as c')
            ->groupBy('exam_attempts.school_id')
            ->pluck('c', 'school_id');

        $openTickets = DB::table('support_tickets')
            ->whereIn('school_id', $ids)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->selectRaw('school_id, COUNT(*) as c')
            ->groupBy('school_id')
            ->pluck('c', 'school_id');

        $paidNoSlot = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->whereIn('exams.school_id', $ids)
            ->whereIn('exam_registrations.payment_status', self::PAID_STATUSES)
            ->whereNull('exam_registrations.exam_slot_id')
            ->selectRaw('exams.school_id as school_id, COUNT(*) as c')
            ->groupBy('exams.school_id')
            ->pluck('c', 'school_id');

        return $schools->map(function (School $school) use (
            $students,
            $schoolAdmins,
            $publishedExams,
            $attempts,
            $violations,
            $openTickets,
            $paidNoSlot,
        ) {
            $attemptRow = $attempts->get($school->id);
            $metrics = [
                'status' => $school->status ?: ($school->is_active ? 'active' : 'inactive'),
                'students_count' => (int) ($students[$school->id] ?? 0),
                'school_admin_count' => (int) ($schoolAdmins[$school->id] ?? 0),
                'published_exams_count' => (int) ($publishedExams[$school->id] ?? 0),
                'attempts_count' => (int) ($attemptRow->total ?? 0),
                'submitted_attempts' => (int) ($attemptRow->submitted ?? 0),
                'attempts_30d' => (int) ($attemptRow->last_30d ?? 0),
                'violations_count' => (int) ($violations[$school->id] ?? 0),
                'open_tickets' => (int) ($openTickets[$school->id] ?? 0),
                'paid_no_slot_count' => (int) ($paidNoSlot[$school->id] ?? 0),
            ];

            $health = $this->computeHealthScore($metrics);

            return array_merge([
                'id' => $school->id,
                'name' => $school->name,
                'code' => $school->code,
                'city' => $school->city,
                'status' => $metrics['status'],
            ], $health, [
                'metrics' => $metrics,
            ]);
        });
    }

    /**
     * @return array<string, int|float>
     */
    private function rawMetricsForSchool(int $schoolId): array
    {
        $status = School::query()->find($schoolId);
        $attemptStats = ExamAttempt::query()
            ->where('school_id', $schoolId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN submitted_at IS NOT NULL THEN 1 ELSE 0 END) as submitted')
            ->selectRaw('AVG(score) as avg_score')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as last_30d', [now()->subDays(30)])
            ->first();

        $regStats = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->where('exams.school_id', $schoolId)
            ->selectRaw('COUNT(*) as regs_count')
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') THEN 1 ELSE 0 END) as paid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('pending','failed') THEN 1 ELSE 0 END) as unpaid_count")
            ->selectRaw("SUM(CASE WHEN exam_registrations.payment_status IN ('paid','admin_paid') AND exam_registrations.exam_slot_id IS NULL THEN 1 ELSE 0 END) as paid_no_slot_count")
            ->selectRaw('SUM(CASE WHEN exam_registrations.exam_slot_id IS NOT NULL THEN 1 ELSE 0 END) as slotted_count')
            ->first();

        return [
            'status' => $status?->status ?: ($status?->is_active ? 'active' : 'inactive'),
            'students_count' => User::query()->where('school_id', $schoolId)->where('role', 'student')->count(),
            'staff_count' => Admin::query()->where('school_id', $schoolId)->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'school_admin_count' => Admin::query()->where('school_id', $schoolId)->where('role', 'school_admin')->count(),
            'exams_count' => Exam::query()->where('school_id', $schoolId)->count(),
            'published_exams_count' => Exam::query()->where('school_id', $schoolId)->where('status', 'published')->count(),
            'draft_exams_count' => Exam::query()->where('school_id', $schoolId)->where('status', 'draft')->count(),
            'closed_exams_count' => Exam::query()->where('school_id', $schoolId)->where('status', 'closed')->count(),
            'attempts_count' => (int) ($attemptStats->total ?? 0),
            'submitted_attempts' => (int) ($attemptStats->submitted ?? 0),
            'attempts_30d' => (int) ($attemptStats->last_30d ?? 0),
            'attempts_7d' => ExamAttempt::query()->where('school_id', $schoolId)->where('created_at', '>=', now()->subDays(7))->count(),
            'avg_score' => round((float) ($attemptStats->avg_score ?? 0), 1),
            'violations_count' => ExamViolation::query()->whereHas('attempt', fn ($q) => $q->where('school_id', $schoolId))->count(),
            'open_tickets' => (int) DB::table('support_tickets')->where('school_id', $schoolId)->whereNotIn('status', ['resolved', 'closed'])->count(),
            'pending_staff' => StaffRequest::query()->where('school_id', $schoolId)->where('status', 'pending_verification')->count(),
            'pending_admins' => AdminRequest::query()->where('school_id', $schoolId)->where('status', 'pending')->count(),
            'regs_count' => (int) ($regStats->regs_count ?? 0),
            'paid_count' => (int) ($regStats->paid_count ?? 0),
            'unpaid_count' => (int) ($regStats->unpaid_count ?? 0),
            'paid_no_slot_count' => (int) ($regStats->paid_no_slot_count ?? 0),
            'slotted_count' => (int) ($regStats->slotted_count ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array{score: int, band: string, band_class: string, factors: list<array{label: string, impact: string, points: int}>}
     */
    public function computeHealthScore(array $metrics): array
    {
        $score = 100;
        $factors = [];

        $status = strtolower((string) ($metrics['status'] ?? ''));
        if ($status === 'inactive') {
            $score -= 35;
            $factors[] = ['label' => 'School is inactive', 'impact' => 'negative', 'points' => -35];
        } elseif ($status === 'draft') {
            $score -= 20;
            $factors[] = ['label' => 'School still in draft', 'impact' => 'negative', 'points' => -20];
        }

        if ((int) ($metrics['school_admin_count'] ?? 0) === 0) {
            $score -= 15;
            $factors[] = ['label' => 'No school admin assigned', 'impact' => 'negative', 'points' => -15];
        }

        if ($status === 'active' && (int) ($metrics['students_count'] ?? 0) === 0) {
            $score -= 12;
            $factors[] = ['label' => 'Active school with zero students', 'impact' => 'negative', 'points' => -12];
        }

        $paidNoSlot = (int) ($metrics['paid_no_slot_count'] ?? 0);
        if ($paidNoSlot > 0) {
            $deduct = min(12, $paidNoSlot * 3);
            $score -= $deduct;
            $factors[] = ['label' => "{$paidNoSlot} paid olympiad reg(s) missing slot", 'impact' => 'negative', 'points' => -$deduct];
        }

        $openTickets = (int) ($metrics['open_tickets'] ?? 0);
        if ($openTickets > 0) {
            $deduct = min(10, $openTickets * 2);
            $score -= $deduct;
            $factors[] = ['label' => "{$openTickets} open support ticket(s)", 'impact' => 'negative', 'points' => -$deduct];
        }

        $attempts = (int) ($metrics['attempts_count'] ?? 0);
        $violations = (int) ($metrics['violations_count'] ?? 0);
        if ($attempts > 0) {
            $violationRate = ($violations / $attempts) * 100;
            if ($violationRate > 15) {
                $score -= 15;
                $factors[] = ['label' => 'High violation rate ('.round($violationRate, 1).'%)', 'impact' => 'negative', 'points' => -15];
            } elseif ($violationRate > 8) {
                $score -= 8;
                $factors[] = ['label' => 'Elevated violation rate ('.round($violationRate, 1).'%)', 'impact' => 'negative', 'points' => -8];
            }
        }

        $submitted = (int) ($metrics['submitted_attempts'] ?? 0);
        if ($attempts > 5) {
            $completion = ($submitted / $attempts) * 100;
            if ($completion < 55) {
                $score -= 10;
                $factors[] = ['label' => 'Low exam completion rate ('.round($completion, 0).'%)', 'impact' => 'negative', 'points' => -10];
            }
        }

        $students = (int) ($metrics['students_count'] ?? 0);
        $published = (int) ($metrics['published_exams_count'] ?? 0);
        $attempts30d = (int) ($metrics['attempts_30d'] ?? 0);
        if ($students > 0 && $published > 0 && $attempts30d === 0) {
            $score -= 10;
            $factors[] = ['label' => 'No exam attempts in the last 30 days', 'impact' => 'negative', 'points' => -10];
        }

        if ((int) ($metrics['attempts_7d'] ?? 0) >= 10) {
            $score += 5;
            $factors[] = ['label' => 'Strong activity in the last 7 days', 'impact' => 'positive', 'points' => 5];
        }

        $score = max(0, min(100, $score));

        $band = match (true) {
            $score >= 80 => 'Healthy',
            $score >= 60 => 'Watch',
            default => 'At risk',
        };

        $bandClass = match (true) {
            $score >= 80 => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
            $score >= 60 => 'bg-amber-100 text-amber-900 ring-amber-600/20',
            default => 'bg-red-100 text-red-800 ring-red-600/20',
        };

        $negativeCount = collect($factors)->where('impact', 'negative')->count();

        return [
            'score' => $score,
            'band' => $band,
            'band_class' => $bandClass,
            'factors' => $factors,
            'flags_count' => $negativeCount,
        ];
    }

    /**
     * @return list<array{step: string, count: int, pct: float}>
     */
    private function olympiadFunnelForSchool(int $schoolId): array
    {
        $baseQuery = ExamRegistration::query()
            ->join('exams', 'exams.id', '=', 'exam_registrations.exam_id')
            ->where('exams.school_id', $schoolId);

        $total = (clone $baseQuery)->count();
        $paid = (clone $baseQuery)->whereIn('exam_registrations.payment_status', self::PAID_STATUSES)->count();
        $slotted = (clone $baseQuery)->whereNotNull('exam_registrations.exam_slot_id')->count();
        $attempted = (clone $baseQuery)
            ->whereIn('exam_registrations.payment_status', self::PAID_STATUSES)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('exam_attempts')
                    ->whereColumn('exam_attempts.exam_id', 'exam_registrations.exam_id')
                    ->whereColumn('exam_attempts.user_id', 'exam_registrations.user_id');
            })
            ->count();

        $denom = max(1, $total);

        return collect([
            ['step' => 'Registrations', 'count' => $total],
            ['step' => 'Paid', 'count' => $paid],
            ['step' => 'Slot assigned', 'count' => $slotted],
            ['step' => 'Exam attempted', 'count' => $attempted],
        ])->map(fn (array $row) => array_merge($row, [
            'pct' => round(($row['count'] / $denom) * 100, 1),
        ]))->all();
    }

    /**
     * SQL expression: active seconds per attempt (start → submit/terminate/last activity).
     */
    private function attemptActiveSecondsSql(string $table = 'exam_attempts'): string
    {
        return "TIMESTAMPDIFF(SECOND, {$table}.started_at, COALESCE({$table}.submitted_at, {$table}.last_activity_at, {$table}.expires_at, {$table}.started_at))";
    }

    /**
     * Platform exam publishing, participation, and proctoring session hours.
     *
     * @return array<string, mixed>
     */
    public function platformExamUsage(): array
    {
        $liveQuery = Exam::query()
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })
            ->whereHas('schedule', function ($query) {
                $query->where('start_at', '<=', now())->where('end_at', '>=', now());
            });

        $upcomingQuery = Exam::query()
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })
            ->whereHas('schedule', fn ($q) => $q->where('start_at', '>', now()));

        $heldExamIds = ExamAttempt::query()
            ->whereNotNull('started_at')
            ->distinct()
            ->pluck('exam_id');

        $liveExamBase = Exam::query()->where(function ($q) {
            $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
        });

        $summary = [
            'published' => (clone $liveExamBase)->where('status', 'published')->count(),
            'draft' => (clone $liveExamBase)->where('status', 'draft')->count(),
            'closed' => (clone $liveExamBase)->where('status', 'closed')->count(),
            'live_now' => (clone $liveQuery)->count(),
            'upcoming' => (clone $upcomingQuery)->count(),
            'held' => (clone $liveExamBase)->whereIn('id', $heldExamIds)->count(),
            'mock_published' => Exam::query()->where('exam_type', 'mock')->where('status', 'published')->count(),
            'unique_students' => ExamAttempt::query()->whereNotNull('started_at')->distinct('user_id')->count('user_id'),
            'attempts_started' => ExamAttempt::query()->whereNotNull('started_at')->count(),
            'attempts_submitted' => ExamAttempt::query()->whereNotNull('submitted_at')->count(),
            'attempts_in_progress' => ExamAttempt::query()->where('status', 'in_progress')->count(),
        ];

        $durationExpr = $this->attemptActiveSecondsSql();
        $totalSeconds = (int) ExamAttempt::query()
            ->whereNotNull('started_at')
            ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as total_seconds")
            ->value('total_seconds');

        $seconds30d = (int) ExamAttempt::query()
            ->whereNotNull('started_at')
            ->where('started_at', '>=', now()->subDays(30))
            ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as s")
            ->value('s');

        $summary['student_session_hours_total'] = round($totalSeconds / 3600, 2);
        $summary['student_session_hours_30d'] = round($seconds30d / 3600, 2);

        // Close stale open proctor sessions (no heartbeat for 3+ minutes) before summing.
        \App\Models\ProctorMonitorSession::query()
            ->whereNull('ended_at')
            ->where('last_heartbeat_at', '<', now()->subMinutes(3))
            ->get()
            ->each->end();

        $proctorSecs = (int) \App\Models\ProctorMonitorSession::query()->sum('duration_seconds');
        $proctorSecs30d = (int) \App\Models\ProctorMonitorSession::query()
            ->where('started_at', '>=', now()->subDays(30))
            ->sum('duration_seconds');

        $summary['proctor_hours_total'] = round($proctorSecs / 3600, 2);
        $summary['proctor_hours_30d'] = round($proctorSecs30d / 3600, 2);
        // Prefer true invigilator viewer hours when any exist; else fall back to student session proxy.
        $summary['monitoring_hours_total'] = $summary['proctor_hours_total'] > 0
            ? $summary['proctor_hours_total']
            : $summary['student_session_hours_total'];
        $summary['monitoring_hours_30d'] = $summary['proctor_hours_30d'] > 0
            ? $summary['proctor_hours_30d']
            : $summary['student_session_hours_30d'];
        $summary['monitoring_hours_source'] = $summary['proctor_hours_total'] > 0 ? 'proctor' : 'student_session';

        $scheduleHours = DB::table('exams')
            ->join('exam_schedules', 'exam_schedules.exam_id', '=', 'exams.id')
            ->whereIn('exams.id', $heldExamIds)
            ->where(function ($q) {
                $q->whereNull('exams.exam_type')->orWhere('exams.exam_type', '!=', 'mock');
            })
            ->selectRaw('COALESCE(SUM(TIMESTAMPDIFF(SECOND, exam_schedules.start_at, exam_schedules.end_at)), 0) as secs')
            ->value('secs');

        $summary['scheduled_window_hours'] = round(((int) $scheduleHours) / 3600, 2);

        $monthlyHours = collect(range(5, 0, -1))->map(function (int $offset) use ($durationExpr) {
            $start = now()->subMonths($offset)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $secs = ExamAttempt::query()
                ->whereNotNull('started_at')
                ->whereBetween('started_at', [$start, $end])
                ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as s")
                ->value('s');

            return [
                'label' => $start->format('M Y'),
                'hours' => round(((int) $secs) / 3600, 2),
                'attempts' => ExamAttempt::query()
                    ->whereNotNull('started_at')
                    ->whereBetween('started_at', [$start, $end])
                    ->count(),
            ];
        });
        $hoursPeak = max(0.1, (float) $monthlyHours->max('hours'));

        $bySchool = DB::table('schools')
            ->leftJoin('exams', 'exams.school_id', '=', 'schools.id')
            ->leftJoin('exam_attempts', function ($join) {
                $join->on('exam_attempts.exam_id', '=', 'exams.id')
                    ->whereNotNull('exam_attempts.started_at');
            })
            ->selectRaw('schools.id as school_id')
            ->selectRaw('schools.name as school_name')
            ->selectRaw('schools.code as school_code')
            ->selectRaw("SUM(CASE WHEN exams.status = 'published' AND (exams.exam_type IS NULL OR exams.exam_type != 'mock') THEN 1 ELSE 0 END) as published_count")
            ->selectRaw('COUNT(DISTINCT CASE WHEN exam_attempts.started_at IS NOT NULL THEN exams.id END) as held_count')
            ->selectRaw('COUNT(DISTINCT exam_attempts.user_id) as students_count')
            ->selectRaw('COUNT(exam_attempts.id) as attempts_count')
            ->selectRaw("COALESCE(SUM({$this->attemptActiveSecondsSql('exam_attempts')}), 0) as monitoring_seconds")
            ->groupBy('schools.id', 'schools.name', 'schools.code')
            ->havingRaw('attempts_count > 0 OR published_count > 0')
            ->orderByDesc('monitoring_seconds')
            ->limit(25)
            ->get()
            ->map(fn ($row) => (object) [
                'school_id' => $row->school_id,
                'school_name' => $row->school_name,
                'school_code' => $row->school_code,
                'published_count' => (int) $row->published_count,
                'held_count' => (int) $row->held_count,
                'students_count' => (int) $row->students_count,
                'attempts_count' => (int) $row->attempts_count,
                'monitoring_hours' => round(((int) $row->monitoring_seconds) / 3600, 2),
            ]);

        $topExams = Exam::query()
            ->with('school:id,name')
            ->withCount(['attempts as started_attempts_count' => fn ($q) => $q->whereNotNull('started_at')])
            ->whereHas('attempts', fn ($q) => $q->whereNotNull('started_at'))
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })
            ->get(['id', 'title', 'school_id', 'status', 'class', 'subject'])
            ->map(function (Exam $exam) use ($durationExpr) {
                $secs = ExamAttempt::query()
                    ->where('exam_id', $exam->id)
                    ->whereNotNull('started_at')
                    ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as s")
                    ->value('s');

                return (object) [
                    'id' => $exam->id,
                    'title' => $exam->title,
                    'school_name' => $exam->school?->name,
                    'status' => $exam->status,
                    'class' => $exam->class,
                    'subject' => $exam->subject,
                    'students_count' => ExamAttempt::query()->where('exam_id', $exam->id)->whereNotNull('started_at')->distinct('user_id')->count('user_id'),
                    'attempts_count' => (int) $exam->started_attempts_count,
                    'monitoring_hours' => round(((int) $secs) / 3600, 2),
                ];
            })
            ->sortByDesc('monitoring_hours')
            ->take(15)
            ->values();

        return compact('summary', 'monthlyHours', 'hoursPeak', 'bySchool', 'topExams');
    }

    /**
     * Per-school exam usage (for School 360 usage tab).
     *
     * @return array<string, mixed>
     */
    public function schoolExamUsage(int $schoolId): array
    {
        $liveExamBase = Exam::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            });

        $heldIds = ExamAttempt::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('started_at')
            ->distinct()
            ->pluck('exam_id');

        $summary = [
            'published' => (clone $liveExamBase)->where('status', 'published')->count(),
            'draft' => (clone $liveExamBase)->where('status', 'draft')->count(),
            'closed' => (clone $liveExamBase)->where('status', 'closed')->count(),
            'held' => (clone $liveExamBase)->whereIn('id', $heldIds)->count(),
            'live_now' => (clone $liveExamBase)->where('status', 'published')->whereHas('schedule', function ($q) {
                $q->where('start_at', '<=', now())->where('end_at', '>=', now());
            })->count(),
            'unique_students' => ExamAttempt::query()->where('school_id', $schoolId)->whereNotNull('started_at')->distinct('user_id')->count('user_id'),
            'attempts_started' => ExamAttempt::query()->where('school_id', $schoolId)->whereNotNull('started_at')->count(),
            'attempts_submitted' => ExamAttempt::query()->where('school_id', $schoolId)->whereNotNull('submitted_at')->count(),
            'attempts_in_progress' => ExamAttempt::query()->where('school_id', $schoolId)->where('status', 'in_progress')->count(),
        ];

        $durationExpr = $this->attemptActiveSecondsSql();
        $secs = ExamAttempt::query()
            ->where('school_id', $schoolId)
            ->whereNotNull('started_at')
            ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as s")
            ->value('s');
        $summary['monitoring_hours_total'] = round(((int) $secs) / 3600, 2);

        $exams = Exam::query()
            ->where('school_id', $schoolId)
            ->with('schedule')
            ->withCount(['attempts as started_count' => fn ($q) => $q->whereNotNull('started_at')])
            ->where(function ($q) {
                $q->whereNull('exam_type')->orWhere('exam_type', '!=', 'mock');
            })
            ->latest()
            ->take(20)
            ->get()
            ->map(function (Exam $exam) use ($durationExpr) {
                $examSecs = ExamAttempt::query()
                    ->where('exam_id', $exam->id)
                    ->whereNotNull('started_at')
                    ->selectRaw("COALESCE(SUM({$durationExpr}), 0) as s")
                    ->value('s');

                return (object) [
                    'id' => $exam->id,
                    'title' => $exam->title,
                    'status' => $exam->status,
                    'class' => $exam->class,
                    'students' => ExamAttempt::query()->where('exam_id', $exam->id)->whereNotNull('started_at')->distinct('user_id')->count('user_id'),
                    'attempts' => (int) $exam->started_count,
                    'monitoring_hours' => round(((int) $examSecs) / 3600, 2),
                    'schedule_label' => $exam->schedule
                        ? $exam->schedule->start_at->format('d M Y H:i').' – '.$exam->schedule->end_at->format('H:i')
                        : '—',
                ];
            });

        return compact('summary', 'exams');
    }
}
