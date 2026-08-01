<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminPortalController extends ProxyController
{
    public function dashboard(Request $request): JsonResponse
    {
        $analytics = $this->safeCall(
            fn () => $this->downstream->get('reporting', '/api/v1/reports/analytics', $this->bearer($request))
        );
        $platform = $this->safeCall(
            fn () => $this->downstream->get('platform', '/api/v1/platform/status', $this->bearer($request))
        );

        return $this->jsonAggregate([
            'analytics' => ($analytics['status'] ?? 500) === 200 ? ($analytics['body'] ?? null) : null,
            'analytics_error' => ($analytics['status'] ?? 500) !== 200 ? ($analytics['body'] ?? null) : null,
            'platform' => ($platform['status'] ?? 500) === 200 ? ($platform['body'] ?? null) : null,
            'platform_error' => ($platform['status'] ?? 500) !== 200 ? ($platform['body'] ?? null) : null,
        ]);
    }

    public function schools(Request $request): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/schools', $request->query());
    }

    public function schoolShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/schools/'.$id);
    }

    public function admins(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/admins', $request->query());
    }

    public function settings(Request $request): Response
    {
        return $this->proxyGet($request, 'settings', '/api/v1/settings', $request->query());
    }

    public function reportsExams(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/reports/exams', $request->query());
    }

    public function reportsSchools(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/reports/schools', $request->query());
    }

    public function securityLogs(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/security-logs', $request->query());
    }

    public function platformStatus(Request $request): Response
    {
        return $this->proxyGet($request, 'platform', '/api/v1/platform/status');
    }
}
