<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentPortalController extends ProxyController
{
    /** Dashboard: student-service + unread notifications. */
    public function dashboard(Request $request): Response
    {
        $dashboard = $this->safeCall(
            fn () => $this->downstream->get('student', '/api/v1/student/dashboard', $this->bearer($request))
        );
        $unread = $this->safeCall(
            fn () => $this->downstream->get('student', '/api/v1/student/notifications/unread-count', $this->bearer($request))
        );

        if (($dashboard['status'] ?? 500) !== 200 || ! is_array($dashboard['body'] ?? null)) {
            return $this->toResponse($dashboard);
        }

        $body = $dashboard['body'];
        $body['unread_notifications'] = is_array($unread['body'] ?? null)
            ? ($unread['body']['count'] ?? $unread['body']['unread_count'] ?? $unread['body'])
            : 0;

        return response()->json($body, 200);
    }

    public function profile(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/profile');
    }

    public function instructions(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/instructions');
    }

    public function notifications(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/notifications', $request->query());
    }

    public function unreadNotificationCount(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/notifications/unread-count');
    }

    public function markAllNotificationsRead(Request $request): Response
    {
        return $this->proxyPost($request, 'student', '/api/v1/student/notifications/mark-all-read');
    }

    public function elearning(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/elearning', $request->query());
    }

    public function elearningClass(Request $request, string $class): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/elearning/classes/'.$class, $request->query());
    }

    public function results(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/results', $request->query());
    }

    public function resultShow(Request $request, int $attempt): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/results/'.$attempt);
    }

    public function examHistory(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/exams/history', $request->query());
    }

    /** Live exam helpers: exam-engine + proctoring LiveKit config. */
    public function liveExamContext(Request $request): JsonResponse
    {
        $examId = (int) $request->integer('exam_id');
        $attemptId = (int) $request->integer('attempt_id');

        $attempt = $attemptId > 0
            ? $this->safeCall(fn () => $this->downstream->get('exam_engine', '/api/v1/attempts/'.$attemptId, $this->bearer($request)))
            : ['status' => 200, 'body' => null];

        $livekit = $this->safeCall(
            fn () => $this->downstream->get('proctoring', '/api/v1/livekit/config', $this->bearer($request))
        );

        return $this->jsonAggregate([
            'exam_id' => $examId ?: null,
            'attempt' => ($attempt['status'] ?? 500) === 200 ? ($attempt['body'] ?? null) : null,
            'attempt_error' => ($attempt['status'] ?? 500) !== 200 ? ($attempt['body'] ?? null) : null,
            'livekit' => ($livekit['status'] ?? 500) === 200 ? ($livekit['body'] ?? null) : null,
            'livekit_error' => ($livekit['status'] ?? 500) !== 200 ? ($livekit['body'] ?? null) : null,
        ]);
    }
}
