<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPortalController extends ProxyController
{
    /** Dashboard aggregate: reporting analytics + exam list snippet + school context. */
    public function dashboard(Request $request): JsonResponse
    {
        $analytics = $this->safeCall(
            fn () => $this->downstream->get('reporting', '/api/v1/admin/reports/analytics', $this->bearer($request))
        );
        $exams = $this->safeCall(
            fn () => $this->downstream->get('reporting', '/api/v1/admin/reports/exams', $this->bearer($request), [
                'per_page' => 5,
            ])
        );
        $schoolId = $this->schoolId($request);

        return $this->jsonAggregate([
            'school_id' => $schoolId,
            'analytics' => ($analytics['status'] ?? 500) === 200 ? ($analytics['body'] ?? null) : null,
            'analytics_error' => ($analytics['status'] ?? 500) !== 200 ? ($analytics['body'] ?? null) : null,
            'recent_exams' => ($exams['status'] ?? 500) === 200 ? ($exams['body'] ?? null) : null,
            'recent_exams_error' => ($exams['status'] ?? 500) !== 200 ? ($exams['body'] ?? null) : null,
        ]);
    }

    // --- Students (student-service) ---

    public function students(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/students', $request->query());
    }

    public function studentStore(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students', $request->all());
    }

    public function studentNextAdmissionNumber(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/students/next-admission-number', $request->query());
    }

    public function studentBulkImport(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students/bulk-import', $request->all());
    }

    public function studentBulkProfiles(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students/bulk-profiles', $request->all());
    }

    public function studentBatchGrade(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students/batch-grade', $request->all());
    }

    public function studentShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/students/'.$id);
    }

    public function studentUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'student', '/api/v1/admin/students/'.$id, $request->all());
    }

    public function studentDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'student', '/api/v1/admin/students/'.$id);
    }

    public function studentApplyProfile(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students/'.$id.'/profile', $request->all());
    }

    public function studentPasswordReset(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/students/'.$id.'/password/reset', $request->all());
    }

    // --- Exams (exam-engine: /api/v1/exams) ---

    public function exams(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/exams', $request->query());
    }

    public function examStore(Request $request): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/exams', $request->all());
    }

    public function examShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/exams/'.$id);
    }

    public function examUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'exam_engine', '/api/v1/exams/'.$id, $request->all());
    }

    public function examAttachQuestions(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'exam_engine', '/api/v1/exams/'.$id.'/questions', $request->all());
    }

    public function examSchedule(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'exam_engine', '/api/v1/exams/'.$id.'/schedule', $request->all());
    }

    public function examPublish(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/exams/'.$id.'/publish', $request->all());
    }

    public function examClose(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/exams/'.$id.'/close', $request->all());
    }

    public function examSlots(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/exams/'.$examId.'/slots', $request->query());
    }

    public function examSlotStore(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/exams/'.$examId.'/slots', $request->all());
    }

    public function examSlotUpdate(Request $request, int $examId, int $slotId): Response
    {
        return $this->proxyPut($request, 'exam_engine', '/api/v1/exams/'.$examId.'/slots/'.$slotId, $request->all());
    }

    public function examSlotDestroy(Request $request, int $examId, int $slotId): Response
    {
        return $this->proxyDelete($request, 'exam_engine', '/api/v1/exams/'.$examId.'/slots/'.$slotId);
    }

    public function attemptTerminate(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/attempts/'.$attemptId.'/terminate', $request->all());
    }

    public function attemptForceSubmit(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/attempts/'.$attemptId.'/force-submit', $request->all());
    }

    public function attemptExtend(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/attempts/'.$attemptId.'/extend', $request->all());
    }

    public function resultsPending(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/results/pending', $request->query());
    }

    public function resultsAttempts(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/results/attempts', $request->query());
    }

    public function attemptShow(Request $request, int $attemptId): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/attempts/'.$attemptId);
    }

    public function answerMarkCorrect(Request $request, int $answerId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/answers/'.$answerId.'/correct', $request->all());
    }

    public function answerMarkWrong(Request $request, int $answerId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/answers/'.$answerId.'/wrong', $request->all());
    }

    public function examSolution(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/exams/'.$examId.'/solution');
    }

    public function resultApprove(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/attempts/'.$attemptId.'/approve', $request->all());
    }

    public function resultReject(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/attempts/'.$attemptId.'/reject', $request->all());
    }

    // --- Questions (question-bank: /api/v1/questions) ---

    public function questions(Request $request): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/questions', $request->query());
    }

    public function questionStore(Request $request): Response
    {
        return $this->proxyPost($request, 'question_bank', '/api/v1/questions', $request->all());
    }

    public function questionShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/questions/'.$id);
    }

    public function questionUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'question_bank', '/api/v1/questions/'.$id, $request->all());
    }

    public function questionDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'question_bank', '/api/v1/questions/'.$id);
    }

    public function questionMeta(Request $request): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/questions/meta', $request->query());
    }

    public function questionImport(Request $request): Response
    {
        $files = [];
        if ($request->hasFile('file')) {
            $files['file'] = $request->file('file');
        }

        return $this->proxyPostMultipart(
            $request,
            'question_bank',
            '/api/v1/questions/import',
            $request->except(['file']),
            $files
        );
    }

    public function questionImportSample(Request $request): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/questions/import/sample', $request->query());
    }

    public function passages(Request $request): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/passages', $request->query());
    }

    public function passageStore(Request $request): Response
    {
        return $this->proxyPost($request, 'question_bank', '/api/v1/passages', $request->all());
    }

    public function passageShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/passages/'.$id);
    }

    public function passageUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'question_bank', '/api/v1/passages/'.$id, $request->all());
    }

    public function passageDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'question_bank', '/api/v1/passages/'.$id);
    }

    public function schoolShow(Request $request): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/schools/me');
    }

    public function schoolUpdate(Request $request): Response
    {
        return $this->proxyPut($request, 'school', '/api/v1/schools/me', $request->all());
    }

    public function schoolLogoUpload(Request $request): Response
    {
        $schoolId = $this->schoolId($request);
        if (! $schoolId) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        $files = [];
        if ($request->hasFile('file')) {
            $files['file'] = $request->file('file');
        } elseif ($request->hasFile('logo')) {
            $files['file'] = $request->file('logo');
        }

        if ($files === []) {
            return response()->json(['success' => false, 'message' => 'Logo file is required.'], 422);
        }

        return $this->proxyPostMultipart(
            $request,
            'media',
            '/api/v1/internal/assets/upload',
            [
                'school_id' => $schoolId,
                'purpose' => 'school_logo',
                'kind' => 'logo',
                'created_by_service' => 'admin-bff',
            ],
            $files
        );
    }

    public function settingsExamRules(Request $request): Response
    {
        $schoolId = $this->schoolId($request);
        if (! $schoolId) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        return $this->proxyGet($request, 'settings', '/api/v1/schools/'.$schoolId.'/exam-rules');
    }

    public function settingsExamRulesUpdate(Request $request): Response
    {
        $schoolId = $this->schoolId($request);
        if (! $schoolId) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        return $this->proxyPut($request, 'settings', '/api/v1/schools/'.$schoolId.'/exam-rules', $request->all());
    }

    public function settingsNotifications(Request $request): Response
    {
        $schoolId = $this->schoolId($request);
        if (! $schoolId) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        return $this->proxyGet($request, 'settings', '/api/v1/schools/'.$schoolId.'/notification-settings');
    }

    public function settingsNotificationsUpdate(Request $request): Response
    {
        $schoolId = $this->schoolId($request);
        if (! $schoolId) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        return $this->proxyPut($request, 'settings', '/api/v1/schools/'.$schoolId.'/notification-settings', $request->all());
    }

    public function notifications(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/admin/notifications', $request->query());
    }

    public function notificationsUnreadCount(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/admin/notifications/unread-count');
    }

    public function notificationsMarkAllRead(Request $request): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/admin/notifications/mark-all-read');
    }

    public function notificationMarkRead(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/admin/notifications/'.$id.'/read');
    }

    public function notificationMarkUnread(Request $request, int $id): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/admin/notifications/'.$id.'/unread');
    }

    public function notificationDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'notification', '/api/v1/admin/notifications/'.$id);
    }

    // --- Registrations (registration-service) ---

    public function registrations(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registrations', $request->query());
    }

    public function registrationStore(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registrations', $request->all());
    }

    public function registrationFromStudents(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registrations/from-students', $request->all());
    }

    public function registrationBulkSlot(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registrations/bulk-slot', $request->all());
    }

    public function registrationAssignSlot(Request $request, int $examId, int $registrationId): Response
    {
        return $this->proxyPost(
            $request,
            'registration',
            '/api/v1/admin/exams/'.$examId.'/registrations/'.$registrationId.'/slot',
            $request->all()
        );
    }

    public function registrationRefund(Request $request, int $examId, int $registrationId): Response
    {
        return $this->proxyPost(
            $request,
            'registration',
            '/api/v1/admin/exams/'.$examId.'/registrations/'.$registrationId.'/refund',
            $request->all()
        );
    }

    public function registrationSettings(Request $request, int $examId): Response
    {
        return $this->proxyPut($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registration-settings', $request->all());
    }

    public function registrationSlots(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'registration', '/api/v1/admin/exams/'.$examId.'/slots', $request->query());
    }

    public function registrationSlotStore(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'registration', '/api/v1/admin/exams/'.$examId.'/slots', $request->all());
    }

    public function registrationSlotUpdate(Request $request, int $examId, int $slotId): Response
    {
        return $this->proxyPut($request, 'registration', '/api/v1/admin/exams/'.$examId.'/slots/'.$slotId, $request->all());
    }

    public function registrationSlotDestroy(Request $request, int $examId, int $slotId): Response
    {
        return $this->proxyDelete($request, 'registration', '/api/v1/admin/exams/'.$examId.'/slots/'.$slotId);
    }

    // --- Staff (admin-service) ---

    public function staff(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/staff', $request->query());
    }

    public function staffStore(Request $request): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/staff', $request->all());
    }

    public function staffShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/staff/'.$id);
    }

    public function staffUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'admin', '/api/v1/staff/'.$id, $request->all());
    }

    public function staffDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'admin', '/api/v1/staff/'.$id);
    }

    public function staffRequests(Request $request): Response
    {
        return $this->proxyGet($request, 'school', '/api/v1/staff-requests', $request->query());
    }

    public function staffRequestStore(Request $request): Response
    {
        return $this->proxyPost($request, 'school', '/api/v1/staff-requests', $request->all());
    }

    public function adminRequestTargets(Request $request): Response
    {
        return $this->proxyGet($request, 'admin', '/api/v1/admin-requests/targets', $request->query());
    }

    public function adminRequestStore(Request $request): Response
    {
        return $this->proxyPost($request, 'admin', '/api/v1/admin-requests', $request->all());
    }

    // --- Reports ---

    public function reportsExams(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams', $request->query());
    }

    public function reportExamDetail(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id, $request->query());
    }

    public function reportExamDetailExport(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id.'/export', $request->query());
    }

    public function reportExamViolations(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id.'/violations', $request->query());
    }

    public function reportExamViolationsExport(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id.'/violations/export', $request->query());
    }

    public function violationSnapshot(Request $request, int $violationId, string $kind): Response
    {
        return $this->proxyGet(
            $request,
            'reporting',
            '/api/v1/admin/reports/violations/'.$violationId.'/snapshot/'.$kind
        );
    }

    public function violationTerminations(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/violation-terminations', $request->query());
    }

    public function violationTerminationDetail(Request $request, int $attemptId): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/violation-terminations/'.$attemptId);
    }

    public function violationEvidenceZip(Request $request, int $attemptId): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/violation-terminations/'.$attemptId.'/evidence');
    }

    public function reportsAnalytics(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/analytics', $request->query());
    }

    // --- Security logs ---

    public function securityLogs(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/security-logs', $request->query());
    }

    public function securityLogsExport(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/security-logs/export', $request->query());
    }

    public function studentSecurityLogs(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/security-logs/students', $request->query());
    }

    public function studentSecurityLogsExport(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/security-logs/students/export', $request->query());
    }

    // --- E-learning (student-service) ---

    public function elearning(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/elearning', $request->query());
    }

    public function elearningStore(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/admin/elearning', $request->all());
    }

    public function elearningShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/elearning/'.$id);
    }

    public function elearningUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'student', '/api/v1/admin/elearning/'.$id, $request->all());
    }

    public function elearningDestroy(Request $request, int $id): Response
    {
        return $this->proxyDelete($request, 'student', '/api/v1/admin/elearning/'.$id);
    }

    /** Live monitor: proctoring + exam context. */
    public function liveMonitor(Request $request, int $examId): JsonResponse
    {
        $monitor = $this->safeCall(
            fn () => $this->downstream->get('proctoring', '/api/v1/exams/'.$examId.'/live-monitor', $this->bearer($request))
        );
        $exam = $this->safeCall(
            fn () => $this->downstream->get('exam_engine', '/api/v1/exams/'.$examId, $this->bearer($request))
        );

        return $this->jsonAggregate([
            'school_id' => $this->schoolId($request),
            'exam' => ($exam['status'] ?? 500) === 200 ? ($exam['body'] ?? null) : null,
            'exam_error' => ($exam['status'] ?? 500) !== 200 ? ($exam['body'] ?? null) : null,
            'live' => ($monitor['status'] ?? 500) === 200 ? ($monitor['body'] ?? null) : null,
            'live_error' => ($monitor['status'] ?? 500) !== 200 ? ($monitor['body'] ?? null) : null,
        ]);
    }

    public function monitorBlocksIndex(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'proctoring', '/api/v1/exams/'.$examId.'/monitor-blocks', $request->query());
    }

    public function monitorBlocksStore(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/exams/'.$examId.'/monitor-blocks', $request->all());
    }

    public function monitorBlocksUpdate(Request $request, int $examId, int $blockId): Response
    {
        return $this->proxyPut($request, 'proctoring', '/api/v1/exams/'.$examId.'/monitor-blocks/'.$blockId, $request->all());
    }

    public function monitorBlocksDestroy(Request $request, int $examId, int $blockId): Response
    {
        return $this->proxyDelete($request, 'proctoring', '/api/v1/exams/'.$examId.'/monitor-blocks/'.$blockId);
    }

    public function monitorBlocksAutoAssign(Request $request, int $examId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/exams/'.$examId.'/monitor-blocks/auto-assign', $request->all());
    }

    public function monitorStudentMove(Request $request, int $examId, int $studentId): Response
    {
        return $this->proxyPost(
            $request,
            'proctoring',
            '/api/v1/exams/'.$examId.'/students/'.$studentId.'/monitor-block',
            $request->all()
        );
    }

    public function monitorStudentsBulkMove(Request $request, int $examId): Response
    {
        return $this->proxyPost(
            $request,
            'proctoring',
            '/api/v1/exams/'.$examId.'/students/bulk-monitor-block',
            $request->all()
        );
    }

    public function attemptRequestStream(Request $request, int $attemptId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/attempts/'.$attemptId.'/streams/request', $request->all());
    }

    public function attemptLivekitToken(Request $request, int $attemptId): Response
    {
        return $this->proxyGet($request, 'proctoring', '/api/v1/attempts/'.$attemptId.'/livekit-token', $request->query());
    }

    public function streamPoll(Request $request, int $streamId): Response
    {
        return $this->proxyGet($request, 'proctoring', '/api/v1/streams/'.$streamId.'/poll', $request->query());
    }

    public function streamSignal(Request $request, int $streamId): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/streams/'.$streamId.'/signal', $request->all());
    }
}
