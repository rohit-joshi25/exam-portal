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

    public function students(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/students', $request->query());
    }

    public function studentShow(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/admin/students/'.$id);
    }

    public function studentUpdate(Request $request, int $id): Response
    {
        return $this->proxyPut($request, 'student', '/api/v1/admin/students/'.$id, $request->all());
    }

    public function exams(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/admin/exams', $request->query());
    }

    public function questions(Request $request): Response
    {
        return $this->proxyGet($request, 'question_bank', '/api/v1/admin/questions', $request->query());
    }

    public function reportsExams(Request $request): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams', $request->query());
    }

    public function reportExamDetail(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id, $request->query());
    }

    public function reportExamViolations(Request $request, int $id): Response
    {
        return $this->proxyGet($request, 'reporting', '/api/v1/admin/reports/exams/'.$id.'/violations', $request->query());
    }

    public function registrations(Request $request, int $examId): Response
    {
        return $this->proxyGet($request, 'registration', '/api/v1/admin/exams/'.$examId.'/registrations', $request->query());
    }

    /** Live monitor: proctoring + exam context. */
    public function liveMonitor(Request $request, int $examId): JsonResponse
    {
        $monitor = $this->safeCall(
            fn () => $this->downstream->get('proctoring', '/api/v1/admin/exams/'.$examId.'/live', $this->bearer($request))
        );
        $exam = $this->safeCall(
            fn () => $this->downstream->get('exam_engine', '/api/v1/admin/exams/'.$examId, $this->bearer($request))
        );

        return $this->jsonAggregate([
            'school_id' => $this->schoolId($request),
            'exam' => ($exam['status'] ?? 500) === 200 ? ($exam['body'] ?? null) : null,
            'exam_error' => ($exam['status'] ?? 500) !== 200 ? ($exam['body'] ?? null) : null,
            'live' => ($monitor['status'] ?? 500) === 200 ? ($monitor['body'] ?? null) : null,
            'live_error' => ($monitor['status'] ?? 500) !== 200 ? ($monitor['body'] ?? null) : null,
        ]);
    }
}
