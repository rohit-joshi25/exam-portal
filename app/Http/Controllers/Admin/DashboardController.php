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
