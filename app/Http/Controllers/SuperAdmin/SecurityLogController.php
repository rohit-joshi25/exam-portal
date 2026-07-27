<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ReportingServiceException;
use App\Http\Controllers\Concerns\InteractsWithReportingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityLogController extends Controller
{
    use InteractsWithReportingService;

    public function index(Request $request)
    {
        $query = array_filter([
            'guard' => $request->string('guard')->toString() ?: null,
            'page' => $request->integer('page') ?: null,
            'per_page' => 50,
        ], fn ($v) => $v !== null && $v !== '');

        $body = $this->callReportingJson(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->reportingClient()->listSecurityLogs($token, $refresh, $query)
        );

        $logs = $this->reportingPaginator($request, $body['logs'] ?? [], $body['meta'] ?? []);
        $this->hydrateEnvironmentDetails($logs);

        return view('superadmin.security.logs', compact('logs'));
    }

    public function export(Request $request)
    {
        $client = $this->reportingClient();
        if (! $client->isEnabled()) {
            abort(503, 'Reporting service is disabled.');
        }

        [$token, $refresh] = $this->reportingTokens($request, 'superadmin');
        if ($token === '') {
            abort(503, 'Reporting session token missing. Please log in again.');
        }

        try {
            $result = $client->exportSecurityLogs($token, $refresh, array_filter([
                'guard' => $request->string('guard')->toString() ?: null,
            ]));
        } catch (ReportingServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncReportingTokens($request, $result, 'superadmin');

        if (($result['status'] ?? 0) !== 200) {
            abort(503, 'Reporting service is unavailable.');
        }

        $fileName = 'platform_activity_logs_'.now()->format('Ymd_His').'.csv';

        return response($result['body'], 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function hydrateEnvironmentDetails(iterable $logs): void
    {
        foreach ($logs as $log) {
            $agent = new Agent();
            $agent->setUserAgent((string) ($log->user_agent ?? ''));

            $log->browser = $agent->browser();
            $log->browser_version = $agent->version($log->browser);
            $log->platform = $agent->platform();

            $ip = (string) ($log->ip_address ?? '');
            if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
                $log->location = 'Localhost';
                continue;
            }

            $position = Location::get($ip);
            $log->location = $position ? $position->cityName.', '.$position->countryName : 'Unknown';
        }
    }
}
