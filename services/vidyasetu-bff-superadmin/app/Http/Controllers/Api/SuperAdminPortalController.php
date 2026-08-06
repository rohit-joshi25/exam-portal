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

    public function schoolStore(Request $request): Response
    {
        return $this->proxyPost($request, 'school', '/api/v1/schools', $request->all());
    }

    public function schoolShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/schools/'.$id);
    }

    public function schoolUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'school', '/api/v1/schools/'.$id, $request->all());
    }

    public function schoolToggleSuspension(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'school', '/api/v1/schools/'.$id.'/toggle-suspension', $request->all());
    }

    public function schoolAnalytics(Request $request): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/schools/analytics', $request->query());
    }

    public function schoolPaymentCredentials(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'registration', '/api/v1/superadmin/schools/'.$id.'/payment-credentials');
    }

    public function schoolPaymentCredentialsUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'registration', '/api/v1/superadmin/schools/'.$id.'/payment-credentials', $request->all());
    }

    public function admins(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/admins', $request->query());
    }

    public function adminStore(Request $request): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/admins', $request->all());
    }

    public function adminShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/admins/'.$id);
    }

    public function adminUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'admin', '/api/v1/admins/'.$id, $request->all());
    }

    public function schoolAdminStore(Request $request, int $schoolId): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/schools/'.$schoolId.'/admins', $request->all());
    }

    public function schoolAdminUpdate(Request $request, int $schoolId, int $adminId): Response
    {
        return $this->proxyPut($request, 'admin', '/api/v1/schools/'.$schoolId.'/admins/'.$adminId, $request->all());
    }

    public function subSuperAdmins(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/sub-superadmins', $request->query());
    }

    public function subSuperAdminStore(Request $request): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/sub-superadmins', $request->all());
    }

    public function subSuperAdminShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/sub-superadmins/'.$id);
    }

    public function subSuperAdminUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'admin', '/api/v1/sub-superadmins/'.$id, $request->all());
    }

    public function adminRequests(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/admin-requests', $request->query());
    }

    public function adminRequestAction(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/admin-requests/'.$id.'/action', $request->all());
    }

    public function staffRequests(Request $request): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/superadmin/staff-requests', $request->query());
    }

    public function staffRequestShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/superadmin/staff-requests/'.$id);
    }

    public function staffRequestApprove(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'school', '/api/v1/superadmin/staff-requests/'.$id.'/approve', $request->all());
    }

    public function staffRequestReject(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'school', '/api/v1/superadmin/staff-requests/'.$id.'/reject', $request->all());
    }

    public function rolesPermissionsShow(Request $request, int $schoolId): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/schools/'.$schoolId.'/roles-permissions');
    }

    public function rolesPermissionsUpdate(Request $request, int $schoolId): Response
    {
        return $this->proxyPut($request, 'admin', '/api/v1/schools/'.$schoolId.'/roles-permissions', $request->all());
    }

    public function settings(Request $request): Response
    {
        return $this->proxyGet($request, 'settings', '/api/v1/settings', $request->query());
    }

    public function settingsSystemUpdate(Request $request): Response
    {
        return $this->proxyPut($request, 'settings', '/api/v1/settings/system', $request->all());
    }

    public function settingsDefaultExamRules(Request $request): Response
    {
        return $this->proxyGet($request, 'settings', '/api/v1/settings/default-exam-rules');
    }

    public function settingsDefaultExamRulesUpdate(Request $request): Response
    {
        return $this->proxyPut($request, 'settings', '/api/v1/settings/default-exam-rules', $request->all());
    }

    public function settingsWelcomePortal(Request $request): Response
    {
        return $this->proxyGet($request, 'settings', '/api/v1/settings/welcome-portal-links');
    }

    public function settingsWelcomePortalUpdate(Request $request): Response
    {
        return $this->proxyPut($request, 'settings', '/api/v1/settings/welcome-portal-links', $request->all());
    }

    public function settingsBucket(Request $request, string $bucket): Response
    {
        return $this->proxyGet($request, 'settings', '/api/v1/settings/'.$bucket);
    }

    public function settingsBucketUpdate(Request $request, string $bucket): Response
    {
        return $this->proxyPut($request, 'settings', '/api/v1/settings/'.$bucket, $request->all());
    }

    public function contracts(Request $request): Response
    {
        return $this->proxyGet($request, 'contracts', '/api/v1/contracts', $request->query());
    }

    public function contractStore(Request $request): Response
    {
        return $this->proxyPost($request, 'contracts', '/api/v1/contracts', $request->all());
    }

    public function contractShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'contracts', '/api/v1/contracts/'.$id);
    }

    public function contractUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'contracts', '/api/v1/contracts/'.$id, $request->all());
    }

    public function contractActivate(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'contracts', '/api/v1/contracts/'.$id.'/activate', $request->all());
    }

    public function contractSuspend(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'contracts', '/api/v1/contracts/'.$id.'/suspend', $request->all());
    }

    public function contractRenew(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'contracts', '/api/v1/contracts/'.$id.'/renew', $request->all());
    }

    public function students(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/superadmin/students', $request->query());
    }

    public function studentShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/superadmin/students/'.$id);
    }

    public function studentToggleStatus(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/superadmin/students/'.$id.'/toggle-status', $request->all());
    }

    public function studentTransfer(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/superadmin/students/'.$id.'/transfer', $request->all());
    }

    public function studentBulk(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/superadmin/students/bulk-action', $request->all());
    }

    public function reportsExams(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/reports/exams', $request->query());
    }

    public function reportsSchools(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/reports/schools', $request->query());
    }

    public function reportsViolations(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/reports/violations', $request->query());
    }

    public function securityLogs(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/security-logs', $request->query());
    }

    public function securityLogsExport(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/security-logs/export', $request->query());
    }

    public function platformStatus(Request $request): Response
    {
        return $this->proxyGet($request, 'platform', '/api/v1/platform/status');
    }

    public function exams(Request $request): Response
    {
        return $this->proxyGet($request, 'exam', '/api/v1/exams', $request->query());
    }

    public function examShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'exam', '/api/v1/exams/'.$id);
    }

    public function liveMonitor(Request $request, int $examId): JsonResponse
    {
        $monitor = $this->safeCall(
            fn () => $this->downstream->get('proctoring', '/api/v1/superadmin/exams/'.$examId.'/live-monitor', $this->bearer($request))
        );
        $exam = $this->safeCall(
            fn () => $this->downstream->get('exam', '/api/v1/exams/'.$examId, $this->bearer($request))
        );

        return $this->jsonAggregate([
            'exam' => ($exam['status'] ?? 500) === 200 ? ($exam['body'] ?? null) : null,
            'exam_error' => ($exam['status'] ?? 500) !== 200 ? ($exam['body'] ?? null) : null,
            'live' => ($monitor['status'] ?? 500) === 200 ? ($monitor['body'] ?? null) : null,
            'live_error' => ($monitor['status'] ?? 500) !== 200 ? ($monitor['body'] ?? null) : null,
        ]);
    }

    public function monitorBlocksIndex(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'proctoring', '/api/v1/superadmin/exams/'.$examId.'/monitor-blocks', $request->query());
    }

    public function monitorBlocksStore(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/superadmin/exams/'.$examId.'/monitor-blocks', $request->all());
    }

    public function monitorBlocksUpdate(Request $request, int $examId, int $blockId): Response
    {
        return $this->proxyPut($request, 'proctoring', '/api/v1/superadmin/exams/'.$examId.'/monitor-blocks/'.$blockId, $request->all());
    }

    public function monitorBlocksDestroy(Request $request, int $examId, int $blockId): Response
    {
        return $this->proxyDelete($request, 'proctoring', '/api/v1/superadmin/exams/'.$examId.'/monitor-blocks/'.$blockId);
    }

    public function monitorBlocksAutoAssign(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/superadmin/exams/'.$examId.'/monitor-blocks/auto-assign', $request->all());
    }

    public function monitorStudentMove(Request $request, int $examId, int $studentId): Response
    {
        return $this->proxyPost(
            $request,
            'proctoring',
            '/api/v1/superadmin/exams/'.$examId.'/students/'.$studentId.'/monitor-block',
            $request->all()
        );
    }

    public function monitorStudentsBulkMove(Request $request, int $examId): Response
    {
        return $this->proxyPost(
            $request,
            'proctoring',
            '/api/v1/superadmin/exams/'.$examId.'/students/bulk-monitor-block',
            $request->all()
        );
    }

    public function notifications(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/superadmin/notifications', $request->query());
    }

    public function unreadNotificationCount(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/superadmin/notifications/unread-count');
    }

    public function markAllNotificationsRead(Request $request): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/superadmin/notifications/mark-all-read');
    }

    public function markNotificationRead(Request $request, int $notification): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/superadmin/notifications/'.$notification.'/read');
    }

    public function markNotificationUnread(Request $request, int $notification): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/superadmin/notifications/'.$notification.'/unread');
    }

    public function destroyNotification(Request $request, int $notification): Response
    {
        return $this->proxyDelete($request, 'notification', '/api/v1/superadmin/notifications/'.$notification);
    }
}
