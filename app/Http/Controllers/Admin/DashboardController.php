<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $admin = auth('admin')->user();
        $schoolId = (int) $admin->school_id;

        $totalStudents = User::where('school_id', $schoolId)->where('role', 'student')->count();

        $upcomingExams = Exam::where('school_id', $schoolId)
            ->where('status', 'published')
            ->whereHas('schedule', function ($query) {
                $query->where('start_at', '>', now());
            })
            ->count();

        $liveExams = Exam::where('school_id', $schoolId)
            ->where('status', 'published')
            ->whereHas('schedule', function ($query) {
                $query->where('start_at', '<=', now())
                    ->where('end_at', '>=', now());
            })
            ->count();

        $examIds = Exam::where('school_id', $schoolId)->pluck('id');

        $pendingEvaluations = ExamAttempt::whereIn('exam_id', $examIds)
            ->whereIn('status', ['completed', 'submitted'])->count();

        $violationAlerts = DB::table('exam_violations')
            ->whereIn('attempt_id', function ($query) use ($examIds) {
                $query->select('id')->from('exam_attempts')->whereIn('exam_id', $examIds);
            })
            ->where('created_at', '>=', now()->subDay())
            ->count();

        $recentActivities = ExamAttempt::with('user', 'exam')
            ->whereIn('exam_id', $examIds)
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $olympiad = $this->olympiadStrip($schoolId);
        $support = $this->supportStrip($schoolId);
        $opsToday = $this->opsToday($schoolId);
        $attentionQueue = $this->attentionQueue($schoolId, $olympiad, $support, $pendingEvaluations);

        $quickActions = $this->quickActions($admin);

        return view('admin.dashboard', compact(
            'totalStudents',
            'upcomingExams',
            'liveExams',
            'pendingEvaluations',
            'violationAlerts',
            'recentActivities',
            'olympiad',
            'support',
            'quickActions',
            'opsToday',
            'attentionQueue',
        ));
    }

    /**
     * @return array{olympiads:int,registrations:int,paid:int,pending:int}
     */
    private function olympiadStrip(int $schoolId): array
    {
        $olympiadIds = Exam::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->where('exam_mode', 'olympiad')
                    ->orWhere('registration_enabled', true);
            })
            ->pluck('id');

        if ($olympiadIds->isEmpty()) {
            return [
                'olympiads' => 0,
                'registrations' => 0,
                'paid' => 0,
                'pending' => 0,
            ];
        }

        $regs = ExamRegistration::query()->whereIn('exam_id', $olympiadIds);

        return [
            'olympiads' => $olympiadIds->count(),
            'registrations' => (clone $regs)->count(),
            'paid' => (clone $regs)->whereIn('payment_status', [
                ExamRegistration::PAYMENT_PAID,
                ExamRegistration::PAYMENT_ADMIN_PAID,
            ])->count(),
            'pending' => (clone $regs)->where('payment_status', ExamRegistration::PAYMENT_PENDING)->count(),
        ];
    }

    /**
     * @return array{open:int,unassigned:int,available:bool}
     */
    private function supportStrip(int $schoolId): array
    {
        if ($schoolId <= 0 || ! Schema::hasTable('support_tickets')) {
            return ['open' => 0, 'unassigned' => 0, 'available' => false];
        }

        $openBase = DB::table('support_tickets')
            ->where('school_id', $schoolId)
            ->where('queue', 'school')
            ->whereNotIn('status', ['resolved', 'closed']);

        $open = (clone $openBase)->count();
        $unassigned = (clone $openBase)->whereNull('assignee_id')->count();

        return [
            'open' => $open,
            'unassigned' => $unassigned,
            'available' => true,
        ];
    }

    /**
     * Live + starting-within-24h exams for ops.
     *
     * @return list<array{id:int,title:string,state:string,state_label:string,window:string,is_olympiad:bool,unassigned_slots:?int,monitor_url:string,slots_url:?string}>
     */
    private function opsToday(int $schoolId): array
    {
        $now = now();
        $soon = $now->copy()->addHours(24);

        $exams = Exam::query()
            ->with('schedule')
            ->where('school_id', $schoolId)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) use ($now, $soon) {
                $q->where(function ($inner) use ($now) {
                    $inner->where('start_at', '<=', $now)->where('end_at', '>=', $now);
                })->orWhere(function ($inner) use ($now, $soon) {
                    $inner->where('start_at', '>', $now)->where('start_at', '<=', $soon);
                });
            })
            ->limit(12)
            ->get()
            ->sortBy(fn (Exam $exam) => optional($exam->schedule)->start_at)
            ->take(8)
            ->values();

        $rows = [];
        foreach ($exams as $exam) {
            $start = $exam->schedule?->start_at;
            $end = $exam->schedule?->end_at;
            $isLive = $start && $end && $start <= $now && $end >= $now;
            $isOlympiad = $exam->isOlympiad();

            $unassignedSlots = null;
            if ($isOlympiad) {
                $unassignedSlots = ExamRegistration::query()
                    ->where('exam_id', $exam->id)
                    ->whereIn('payment_status', [
                        ExamRegistration::PAYMENT_PAID,
                        ExamRegistration::PAYMENT_ADMIN_PAID,
                    ])
                    ->whereNull('exam_slot_id')
                    ->count();
            }

            $window = 'Schedule TBA';
            if ($start && $end) {
                $window = $start->timezone(config('app.timezone'))->format('d M, h:i A')
                    .' – '.$end->timezone(config('app.timezone'))->format('h:i A');
            }

            $stateLabel = 'Upcoming';
            if ($isLive) {
                $stateLabel = 'Live now';
            } elseif ($start && $start > $now) {
                $stateLabel = 'Starts '.$start->diffForHumans();
            }

            $rows[] = [
                'id' => (int) $exam->id,
                'title' => (string) $exam->title,
                'state' => $isLive ? 'live' : 'soon',
                'state_label' => $stateLabel,
                'window' => $window,
                'is_olympiad' => $isOlympiad,
                'unassigned_slots' => $unassignedSlots,
                'monitor_url' => route('admin.exams.monitor', $exam->id),
                'slots_url' => $isOlympiad ? route('admin.exams.slots.index', $exam->id) : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array{olympiads:int,registrations:int,paid:int,pending:int}  $olympiad
     * @param  array{open:int,unassigned:int,available:bool}  $support
     * @return list<array{tone:string,title:string,detail:string,href:string}>
     */
    private function attentionQueue(int $schoolId, array $olympiad, array $support, int $pendingEvaluations): array
    {
        $items = [];

        if (($support['unassigned'] ?? 0) > 0) {
            $n = (int) $support['unassigned'];
            $items[] = [
                'tone' => 'amber',
                'title' => $n.' unassigned support ticket'.($n === 1 ? '' : 's'),
                'detail' => 'Institution queue — assign staff so students get a reply.',
                'href' => route('admin.support.index', ['queue' => 'school', 'inbox' => 'open']),
            ];
        }

        if (($olympiad['pending'] ?? 0) > 0) {
            $n = (int) $olympiad['pending'];
            $items[] = [
                'tone' => 'amber',
                'title' => $n.' olympiad registration'.($n === 1 ? '' : 's').' pending payment',
                'detail' => 'Follow up or mark admin-paid from the registrants hub.',
                'href' => route('admin.olympiad-registrants.index', ['payment_status' => 'pending']),
            ];
        }

        $olympiadIds = Exam::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->where('exam_mode', 'olympiad')
                    ->orWhere('registration_enabled', true);
            })
            ->pluck('id');

        if ($olympiadIds->isNotEmpty()) {
            $slotGaps = ExamRegistration::query()
                ->selectRaw('exam_id, COUNT(*) as c')
                ->whereIn('exam_id', $olympiadIds)
                ->whereIn('payment_status', [
                    ExamRegistration::PAYMENT_PAID,
                    ExamRegistration::PAYMENT_ADMIN_PAID,
                ])
                ->whereNull('exam_slot_id')
                ->groupBy('exam_id')
                ->orderByDesc('c')
                ->limit(3)
                ->get();

            $titles = Exam::query()
                ->whereIn('id', $slotGaps->pluck('exam_id'))
                ->pluck('title', 'id');

            foreach ($slotGaps as $gap) {
                $n = (int) $gap->c;
                $title = $titles[$gap->exam_id] ?? ('Exam #'.$gap->exam_id);
                $items[] = [
                    'tone' => 'violet',
                    'title' => $n.' paid student'.($n === 1 ? '' : 's').' without a slot',
                    'detail' => $title,
                    'href' => route('admin.exams.slots.index', $gap->exam_id),
                ];
            }
        }

        if ($pendingEvaluations > 0) {
            $items[] = [
                'tone' => 'slate',
                'title' => $pendingEvaluations.' attempt'.($pendingEvaluations === 1 ? '' : 's').' pending evaluation',
                'detail' => 'Submitted or completed — review results.',
                'href' => route('admin.reports.exams'),
            ];
        }

        return array_slice($items, 0, 6);
    }

    /**
     * @param  \App\Models\Admin  $admin
     * @return list<array{label:string,href:string,icon:string}>
     */
    private function quickActions($admin): array
    {
        $actions = [];

        if ($admin->canAccessSidebarSection('exams')) {
            $actions[] = [
                'label' => 'Create exam',
                'href' => route('admin.exams.create'),
                'icon' => 'bi-plus-lg',
            ];
        }

        if ($admin->canAccessSidebarSection('admissions')) {
            $actions[] = [
                'label' => 'Olympiad registrants',
                'href' => route('admin.olympiad-registrants.index'),
                'icon' => 'bi-people',
            ];
        }

        if ($admin->canAccessSidebarSection('live_exams')) {
            $actions[] = [
                'label' => 'Live exams',
                'href' => route('admin.live-exams.index'),
                'icon' => 'bi-camera-video',
            ];
        }

        $actions[] = [
            'label' => 'Support',
            'href' => route('admin.support.index'),
            'icon' => 'bi-life-preserver',
        ];

        if ($admin->canAccessSidebarSection('users') && method_exists($admin, 'canManageStaffRequests') && $admin->canManageStaffRequests()) {
            $actions[] = [
                'label' => 'Staff workload',
                'href' => route('admin.staff.workload'),
                'icon' => 'bi-bar-chart-line',
            ];
        }

        return $actions;
    }
}
