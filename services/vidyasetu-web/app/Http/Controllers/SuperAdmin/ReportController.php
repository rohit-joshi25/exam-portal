<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ReportController extends Controller
{
    use CallsSuperAdminBff;

    public function analytics(Request $request): View
    {
        try {
            $dash = $this->bffGet($request, '/api/v1/dashboard');
            $analytics = is_array($dash['analytics'] ?? null) ? $dash['analytics'] : [];
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $analytics = [];
        }

        $stats = is_array($analytics['stats'] ?? null) ? $analytics['stats'] : [
            'total_schools' => 0,
            'total_admins' => 0,
            'total_students' => 0,
            'total_exams' => 0,
            'live_exams' => 0,
            'total_attempts' => 0,
            'avg_score' => 0,
        ];

        return view('superadmin.reports.analytics', [
            'stats' => $stats,
            'topSchools' => web_collect(is_array($analytics['top_schools'] ?? null) ? $analytics['top_schools'] : []),
            'recentExams' => web_collect(is_array($analytics['recent_exams'] ?? null) ? $analytics['recent_exams'] : []),
        ]);
    }

    public function exams(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/exams', array_filter([
                'school_id' => $request->query('school_id'),
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $exams = $this->paginateFromBody($request, [
                'data' => $body['exams'] ?? $body['data'] ?? [],
                'meta' => $body['meta'] ?? [],
            ]);
            $schools = web_collect(is_array($body['schools'] ?? null) ? $body['schools'] : []);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $exams = $this->emptyPaginator($request, 20);
            $schools = $this->schoolsOptions($request);
        }

        return view('superadmin.reports.exams', compact('exams', 'schools'));
    }

    public function schools(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/schools', array_filter([
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $schools = $this->paginateFromBody($request, [
                'data' => $body['schools'] ?? $body['data'] ?? [],
                'meta' => $body['meta'] ?? [],
            ], 'data');
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $schools = $this->emptyPaginator($request, 20);
        }

        return view('superadmin.reports.schools', compact('schools'));
    }

    public function violations(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/reports/violations', array_filter([
                'school_id' => $request->query('school_id'),
                'search' => $request->query('search'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $violations = $this->paginateFromBody($request, [
                'data' => $body['violations'] ?? $body['data'] ?? [],
                'meta' => $body['meta'] ?? [],
            ]);
            $schools = is_array($body['schools'] ?? null)
                ? web_collect($body['schools'])
                : $this->schoolsOptions($request);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
            $violations = $this->emptyPaginator($request, 20);
            $schools = $this->schoolsOptions($request);
        }

        if (view()->exists('superadmin.reports.violations')) {
            return view('superadmin.reports.violations', compact('violations', 'schools'));
        }

        return view('superadmin.exams.violation_summary', compact('violations', 'schools'));
    }
}
