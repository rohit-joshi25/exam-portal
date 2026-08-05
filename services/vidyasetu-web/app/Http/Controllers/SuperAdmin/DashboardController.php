<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DashboardController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        $defaults = $this->emptyDashboard();

        try {
            $body = $this->bffGet($request, '/api/v1/dashboard');
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.dashboard', $defaults);
        }

        $analytics = is_array($body['analytics'] ?? null) ? $body['analytics'] : [];
        $stats = is_array($analytics['stats'] ?? null) ? $analytics['stats'] : [];
        $platform = is_array($body['platform'] ?? null) ? $body['platform'] : [];

        $systemHealth = $this->mapSystemHealth($platform);
        $systemAlerts = collect($systemHealth)
            ->filter(fn ($metric) => ($metric['state'] ?? 'healthy') === 'critical')
            ->count();

        $participationTrend = $this->defaultParticipationTrend();
        $peakParticipation = collect($participationTrend)->max('attempts') ?? 0;
        $recentActivities = web_collect(
            is_array($analytics['recent_activities'] ?? null) ? $analytics['recent_activities'] : []
        );

        return view('superadmin.dashboard', [
            'totalSchools' => (int) ($stats['total_schools'] ?? 0),
            'totalAdmins' => (int) ($stats['total_admins'] ?? 0),
            'totalStudents' => (int) ($stats['total_students'] ?? 0),
            'liveExams' => (int) ($stats['live_exams'] ?? 0),
            'pendingApprovals' => 0,
            'schoolGrowthPercentage' => 0,
            'studentGrowthPercentage' => 0,
            'systemAlerts' => $systemAlerts,
            'systemHealth' => $systemHealth,
            'participationTrend' => $participationTrend,
            'peakParticipation' => $peakParticipation,
            'recentActivities' => $recentActivities,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyDashboard(): array
    {
        $participationTrend = $this->defaultParticipationTrend();

        return [
            'totalSchools' => 0,
            'totalAdmins' => 0,
            'totalStudents' => 0,
            'liveExams' => 0,
            'pendingApprovals' => 0,
            'schoolGrowthPercentage' => 0,
            'studentGrowthPercentage' => 0,
            'systemAlerts' => 0,
            'systemHealth' => [],
            'participationTrend' => $participationTrend,
            'peakParticipation' => 0,
            'recentActivities' => collect(),
        ];
    }

    /**
     * @param  array<string, mixed>  $platform
     * @return list<array{label:string,value:string,percentage:int,color:string,state:string}>
     */
    private function mapSystemHealth(array $platform): array
    {
        $metrics = $platform['metrics'] ?? [];
        if (! is_array($metrics) || $metrics === []) {
            return [];
        }

        return array_values(array_map(function ($metric) {
            $row = is_array($metric) ? $metric : [];

            return [
                'label' => (string) ($row['label'] ?? 'Unknown'),
                'value' => (string) ($row['value'] ?? ''),
                'percentage' => (int) ($row['percentage'] ?? 0),
                'color' => (string) ($row['color'] ?? 'gray'),
                'state' => (string) ($row['state'] ?? 'healthy'),
            ];
        }, $metrics));
    }

    /**
     * @return list<array{label:string,full_date:string,attempts:int,height:int}>
     */
    private function defaultParticipationTrend(): array
    {
        return collect(range(6, 0, -1))->map(function (int $offset) {
            $day = now()->subDays($offset)->startOfDay();

            return [
                'label' => $day->format('D'),
                'full_date' => $day->format('d M'),
                'attempts' => 0,
                'height' => 12,
            ];
        })->all();
    }
}
