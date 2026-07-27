<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ReportingServiceException;
use App\Http\Controllers\Concerns\InteractsWithReportingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;

class AdminSecurityLogController extends Controller
{
    use InteractsWithReportingService;

    public function index(Request $request)
    {
        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->listAdminSecurityLogs($token, $refresh, [
                'page' => $request->integer('page') ?: 1,
                'per_page' => 50,
            ])
        );

        $logs = $this->reportingPaginator($request, $body['logs'] ?? [], $body['meta'] ?? []);

        foreach ($logs as $log) {
            $agent = new Agent();
            $agent->setUserAgent((string) ($log->user_agent ?? ''));

            $log->browser = $agent->browser();
            $log->browser_version = $agent->version($log->browser);
            $log->platform = $agent->platform();

            $ip = (string) ($log->ip_address ?? '');
            if ($ip !== '' && $ip !== '127.0.0.1') {
                $position = Location::get($ip);
                $log->location = $position ? $position->cityName.', '.$position->countryName : 'Unknown';
            } else {
                $log->location = 'Localhost';
            }
        }

        return view('admin.security.logs', compact('logs'));
    }

    public function download()
    {
        view('');
    }

    public function export(Request $request)
    {
        $client = $this->reportingClient();
        if (! $client->isEnabled()) {
            abort(503, 'Reporting service is disabled.');
        }

        [$token, $refresh] = $this->reportingTokens($request, 'admin');
        if ($token === '') {
            abort(503, 'Reporting session token missing. Please log in again.');
        }

        try {
            $result = $client->exportAdminSecurityLogs($token, $refresh);
        } catch (ReportingServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncReportingTokens($request, $result, 'admin');

        if (($result['status'] ?? 0) !== 200) {
            abort(503, 'Reporting service is unavailable.');
        }

        $fileName = 'admin_security_logs_'.now()->format('Ymd_His').'.csv';

        return response($result['body'], 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function studentIndex(Request $request)
    {
        abort(503, 'Student security logs via reporting service are not wired on this route yet.');
    }

    public function studentExport()
    {
        abort(503, 'Student security log export via reporting service is not wired on this route yet.');
    }
}
