<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Concerns\InteractsWithReportingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use InteractsWithReportingService;

    public function index()
    {
        return redirect()->route('superadmin.reports.analytics');
    }

    public function analytics(Request $request)
    {
        $body = $this->callReportingJson(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->reportingClient()->superAdminAnalytics($token, $refresh)
        );

        $stats = $body['stats'] ?? [];
        $topSchools = $this->reportingObjects($body['top_schools'] ?? []);
        $recentExams = $this->reportingObjects($body['recent_exams'] ?? []);

        return view('superadmin.reports.analytics', compact('stats', 'topSchools', 'recentExams'));
    }

    public function exams(Request $request)
    {
        $query = array_filter([
            'school_id' => $request->filled('school_id') ? $request->integer('school_id') : null,
            'status' => $request->string('status')->toString() ?: null,
            'page' => $request->integer('page') ?: null,
            'per_page' => 20,
        ], fn ($v) => $v !== null && $v !== '');

        $body = $this->callReportingJson(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->reportingClient()->superAdminExams($token, $refresh, $query)
        );

        $exams = $this->reportingPaginator($request, $body['exams'] ?? [], $body['meta'] ?? []);
        $schools = $this->reportingObjects($body['schools'] ?? []);

        return view('superadmin.reports.exams', compact('exams', 'schools'));
    }

    public function violations()
    {
        return redirect()->route('superadmin.exams.violation-summary');
    }

    public function schools(Request $request)
    {
        $body = $this->callReportingJson(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->reportingClient()->superAdminSchools($token, $refresh, [
                'page' => $request->integer('page') ?: 1,
                'per_page' => 20,
            ])
        );

        $schools = $this->reportingPaginator($request, $body['schools'] ?? [], $body['meta'] ?? []);

        return view('superadmin.reports.schools', compact('schools'));
    }
}
