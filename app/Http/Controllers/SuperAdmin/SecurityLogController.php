<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SecurityLog;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityLogController extends Controller
{
    /** @var list<string> */
    private const LOGIN_EVENTS = [
        'otp_login_success',
        'login_failed',
        'logout',
        'otp_sent',
        'password_otp_sent',
        'password_otp_resent',
        'password_updated',
    ];

    public function index(Request $request)
    {
        $scope = $request->string('scope')->toString() ?: 'login';

        $base = SecurityLog::query();
        $this->applyFilters($base, $request, $scope);

        $summary = $this->buildSummary($scope);

        $eventOptions = SecurityLog::query()
            ->when($scope === 'login', fn ($q) => $q->whereIn('event', self::LOGIN_EVENTS))
            ->selectRaw('event, COUNT(*) as total')
            ->groupBy('event')
            ->orderByDesc('total')
            ->pluck('total', 'event');

        $logs = (clone $base)->latest()->paginate(40)->withQueryString();

        $this->hydrateActorDetails($logs);
        $this->hydrateEnvironmentDetails($logs);

        return view('superadmin.security.logs', compact('logs', 'summary', 'eventOptions', 'scope'));
    }

    public function export(Request $request)
    {
        $scope = $request->string('scope')->toString() ?: 'login';
        $fileName = 'login_history_' . now()->format('Ymd_His') . '.csv';

        return new StreamedResponse(function () use ($request, $scope) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Time',
                'Guard',
                'Role',
                'Name',
                'Email',
                'User ID',
                'Event',
                'IP',
                'Browser',
                'Platform',
                'Description',
                'Route',
                'Method',
            ]);

            $query = SecurityLog::query();
            $this->applyFilters($query, $request, $scope);

            $query->latest()->chunk(500, function ($logs) use ($handle) {
                $this->hydrateActorDetails($logs);
                $this->hydrateEnvironmentDetails($logs);

                foreach ($logs as $log) {
                    fputcsv($handle, [
                        optional($log->created_at)->format('Y-m-d H:i:s'),
                        $log->guard,
                        $log->actor_role,
                        $log->actor_name,
                        $log->actor_email,
                        $log->user_id,
                        $log->event,
                        $log->ip_address,
                        trim(($log->browser ?? '') . ' ' . ($log->browser_version ?? '')),
                        $log->platform,
                        $log->description,
                        data_get($log->payload, 'route_name'),
                        data_get($log->payload, 'method'),
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ]);
    }

    private function applyFilters($query, Request $request, string $scope): void
    {
        if ($scope === 'login') {
            $query->whereIn('event', self::LOGIN_EVENTS);
        }

        if ($request->filled('guard')) {
            $query->where('guard', $request->string('guard')->toString());
        }

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from')->toString());
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%")
                    ->orWhere('user_agent', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $q->orWhere('user_id', (int) $search);
                }
            });
        }
    }

    /**
     * @return array<string, int>
     */
    private function buildSummary(string $scope): array
    {
        $loginBase = SecurityLog::query()->whereIn('event', self::LOGIN_EVENTS);

        return [
            'total_login_events' => (clone $loginBase)->count(),
            'success_today' => (clone $loginBase)
                ->where('event', 'otp_login_success')
                ->whereDate('created_at', now()->toDateString())
                ->count(),
            'failed_today' => (clone $loginBase)
                ->where('event', 'login_failed')
                ->whereDate('created_at', now()->toDateString())
                ->count(),
            'failed_7d' => (clone $loginBase)
                ->where('event', 'login_failed')
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'success_7d' => (clone $loginBase)
                ->where('event', 'otp_login_success')
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'unique_actors_7d' => (clone $loginBase)
                ->where('event', 'otp_login_success')
                ->where('created_at', '>=', now()->subDays(7))
                ->whereNotNull('user_id')
                ->distinct('user_id')
                ->count('user_id'),
            'all_activity' => SecurityLog::query()->count(),
            'scope_label' => $scope === 'login' ? 'login' : 'all',
        ];
    }

    private function hydrateActorDetails(iterable $logs): void
    {
        $groupedIds = [
            'superadmin' => [],
            'admin' => [],
            'student' => [],
            'web' => [],
        ];

        foreach ($logs as $log) {
            if ($log->user_id && array_key_exists($log->guard, $groupedIds)) {
                $groupedIds[$log->guard][] = $log->user_id;
            }
        }

        $superAdmins = SuperAdmin::whereIn('id', array_unique($groupedIds['superadmin']))->get()->keyBy('id');
        $admins = Admin::whereIn('id', array_unique($groupedIds['admin']))->get()->keyBy('id');
        $students = User::whereIn('id', array_unique(array_merge($groupedIds['student'], $groupedIds['web'])))->get()->keyBy('id');

        foreach ($logs as $log) {
            $actor = match ($log->guard) {
                'superadmin' => $superAdmins->get($log->user_id),
                'admin' => $admins->get($log->user_id),
                'student', 'web' => $students->get($log->user_id),
                default => null,
            };

            $log->actor_name = $actor?->name ?? ($log->user_id ? 'Unknown' : 'System / anonymous');
            $log->actor_email = $actor?->email ?? data_get($log->payload, 'email', '—');
            $log->actor_role = $actor?->role ?? ($log->guard === 'student' ? 'student' : $log->guard);
        }
    }

    private function hydrateEnvironmentDetails(iterable $logs): void
    {
        foreach ($logs as $log) {
            $agent = new Agent();
            $agent->setUserAgent((string) $log->user_agent);

            $log->browser = $agent->browser() ?: 'Unknown';
            $log->browser_version = $agent->version($log->browser) ?: '';
            $log->platform = $agent->platform() ?: 'Unknown';
            $log->device = $agent->isDesktop() ? 'Desktop' : ($agent->isTablet() ? 'Tablet' : ($agent->isMobile() ? 'Mobile' : 'Other'));
        }
    }
}
