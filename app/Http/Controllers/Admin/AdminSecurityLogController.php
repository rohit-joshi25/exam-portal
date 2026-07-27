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
        $this->enrichLogs($logs);

        return view('admin.security.logs', compact('logs'));
    }

    public function download()
    {
        view('');
    }

    public function export(Request $request)
    {
        return $this->streamReportingExport(
            $request,
            fn (string $token, string $refresh) => $this->reportingClient()->exportAdminSecurityLogs($token, $refresh),
            'admin_security_logs_'.now()->format('Ymd_His').'.csv',
        );
    }

    public function studentIndex(Request $request)
    {
        $body = $this->callReportingJson(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->reportingClient()->listStudentSecurityLogs($token, $refresh, [
                'page' => $request->integer('page') ?: 1,
                'per_page' => 50,
            ])
        );

        $logs = $this->reportingPaginator($request, $body['logs'] ?? [], $body['meta'] ?? []);
        $this->enrichLogs($logs);

        return view('admin.security.student-logs', compact('logs'));
    }

    public function studentExport(Request $request)
    {
        return $this->streamReportingExport(
            $request,
            fn (string $token, string $refresh) => $this->reportingClient()->exportStudentSecurityLogs($token, $refresh),
            'student_security_logs_'.now()->format('Ymd_His').'.csv',
        );
    }

    /**
     * @param  callable(string,string):array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     */
    private function streamReportingExport(Request $request, callable $call, string $fileName)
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
            $result = $call($token, $refresh);
        } catch (ReportingServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncReportingTokens($request, $result, 'admin');

        if (($result['status'] ?? 0) !== 200) {
            abort(503, 'Reporting service is unavailable.');
        }

        return response($result['body'], 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function enrichLogs($logs): void
    {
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
    }
}
