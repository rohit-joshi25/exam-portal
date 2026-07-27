<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\PlatformServiceException;
use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\SecurityLog;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\Platform\PlatformServiceClient;
use App\Services\School\SchoolServiceClient;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
        private readonly PlatformServiceClient $platform,
    ) {}

    public function index(Request $request)
    {
        // School totals from live school-service (not local monolith DB).
        [$totalSchools, $newSchools] = $this->schoolCountsFromService();
        $totalSchoolsPrevious = max(0, $totalSchools - $newSchools);
        $schoolGrowthPercentage = $totalSchoolsPrevious > 0 ? ($newSchools / $totalSchoolsPrevious) * 100 : ($newSchools > 0 ? 100 : 0);

        $totalAdmins = Admin::whereIn('role', ['school_admin', 'sub_admin', 'staff'])->count();
        $totalStudents = User::where('role', 'student')->count();
        $newStudents = User::where('role', 'student')->where('created_at', '>=', now()->subMonth())->count();
        $totalStudentsPrevious = $totalStudents - $newStudents;
        $studentGrowthPercentage = $totalStudentsPrevious > 0 ? ($newStudents / $totalStudentsPrevious) * 100 : ($newStudents > 0 ? 100 : 0);

        $liveExams = Exam::where('status', 'published')
            ->whereHas('schedule', function ($query) {
                $query->where('start_at', '<=', now())
                    ->where('end_at', '>=', now());
            })
            ->count();

        $pendingStaffRequests = StaffRequest::where('status', 'pending_verification')->count();
        $pendingAdminRequests = AdminRequest::where('status', 'pending')->count();
        $pendingApprovals = $pendingStaffRequests + $pendingAdminRequests;

        $systemHealth = $this->systemHealthMetrics($request);
        $systemAlerts = collect($systemHealth)->filter(fn ($metric) => ($metric['state'] ?? 'healthy') === 'critical')->count();
        $participationTrend = $this->participationTrendMetrics();
        $peakParticipation = collect($participationTrend)->max('attempts') ?? 0;

        $recentActivities = SecurityLog::with('user')->latest()->limit(5)->get();

        return view('superadmin.dashboard', compact(
            'totalSchools', 'schoolGrowthPercentage',
            'totalAdmins',
            'totalStudents', 'studentGrowthPercentage',
            'liveExams', 'pendingApprovals', 'systemAlerts', 'systemHealth',
            'participationTrend', 'peakParticipation',
            'recentActivities'
        ));
    }

    private function participationTrendMetrics(): array
    {
        $days = collect(range(6, 0, -1))
            ->map(fn ($offset) => now()->subDays($offset)->startOfDay())
            ->push(now()->startOfDay())
            ->values();

        $attemptsByDate = ExamAttempt::query()
            ->selectRaw('DATE(COALESCE(started_at, created_at)) as exam_day, COUNT(*) as total_attempts')
            ->where(function ($query) use ($days) {
                $query->where('started_at', '>=', $days->first())
                    ->orWhere('created_at', '>=', $days->first());
            })
            ->groupBy('exam_day')
            ->pluck('total_attempts', 'exam_day');

        $peak = max(1, (int) ($attemptsByDate->max() ?? 0));

        return $days->map(function ($day) use ($attemptsByDate, $peak) {
            $dateKey = $day->toDateString();
            $count = (int) ($attemptsByDate[$dateKey] ?? 0);

            return [
                'label' => $day->format('D'),
                'full_date' => $day->format('d M'),
                'attempts' => $count,
                'height' => max(12, (int) round(($count / $peak) * 100)),
            ];
        })->all();
    }

    /**
     * @return list<array{label:string,value:string,percentage:int,color:string,state:string}>
     */
    private function systemHealthMetrics(Request $request): array
    {
        if (! $this->platform->isEnabled()) {
            abort(503, 'Platform service is disabled.');
        }

        try {
            $result = $this->platform->status(
                (string) $request->session()->get('superadmin_auth_token', ''),
                (string) $request->session()->get('superadmin_refresh_token', ''),
            );
        } catch (PlatformServiceException $e) {
            abort(503, $e->getMessage());
        }

        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            abort(503, 'Platform service is unavailable.');
        }

        $metrics = $result['body']['metrics'] ?? null;
        if (! is_array($metrics) || $metrics === []) {
            abort(503, 'Platform service returned empty health metrics.');
        }

        return array_values(array_map(function ($metric) {
            return [
                'label' => (string) ($metric['label'] ?? 'Unknown'),
                'value' => (string) ($metric['value'] ?? ''),
                'percentage' => (int) ($metric['percentage'] ?? 0),
                'color' => (string) ($metric['color'] ?? 'gray'),
                'state' => (string) ($metric['state'] ?? 'healthy'),
            ];
        }, $metrics));
    }

    /**
     * @return array{0:int,1:int} [total, newThisMonth]
     */
    private function schoolCountsFromService(): array
    {
        try {
            $result = $this->schools->superAdminSchoolAnalytics(
                session('superadmin_auth_token'),
                session('superadmin_refresh_token'),
            );

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $total = (int) ($result['body']['stats']['total'] ?? 0);

                return [$total, 0];
            }
        } catch (SchoolServiceException|\Throwable $e) {
            // Keep dashboard usable; zero signals school-service auth/route issues.
        }

        return [0, 0];
    }
}
