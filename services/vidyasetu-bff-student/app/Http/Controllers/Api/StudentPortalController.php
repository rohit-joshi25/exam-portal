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

        if (($dashboard['status'] ?? 500) !== 200 || ! is_array($dashboard['body'] ?? null)) {
            return $this->toResponse($dashboard);
        }

        $unread = $this->safeCall(
            fn () => $this->downstream->get('notification', '/api/v1/student/notifications/unread-count', $this->bearer($request))
        );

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
        return $this->proxyGet($request, 'notification', '/api/v1/student/notifications', $request->query());
    }

    public function unreadNotificationCount(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/student/notifications/unread-count');
    }

    public function markAllNotificationsRead(Request $request): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/student/notifications/mark-all-read');
    }

    public function markNotificationRead(Request $request, int $notification): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/student/notifications/'.$notification.'/read');
    }

    public function markNotificationUnread(Request $request, int $notification): Response
    {
        return $this->proxyPost($request, 'notification', '/api/v1/student/notifications/'.$notification.'/unread');
    }

    public function destroyNotification(Request $request, int $notification): Response
    {
        return $this->proxyDelete($request, 'notification', '/api/v1/student/notifications/'.$notification);
    }

    public function soundPreference(Request $request): Response
    {
        return $this->proxyGet($request, 'notification', '/api/v1/student/notifications/sound-preference');
    }

    public function updateSoundPreference(Request $request): Response
    {
        return $this->proxyPost(
            $request,
            'notification',
            '/api/v1/student/notifications/sound-preference',
            $request->all()
        );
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

    public function marksheet(Request $request, int $attempt): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/results/'.$attempt.'/marksheet');
    }

    public function examHistory(Request $request): Response
    {
        return $this->proxyGet($request, 'student', '/api/v1/student/exams/history', $request->query());
    }

    public function exams(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/student/exams', $request->query());
    }

    public function examsMock(Request $request): Response
    {
        return $this->proxyGet($request, 'exam_engine', '/api/v1/student/exams/mock', $request->query());
    }

    public function examStart(Request $request, int $exam): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/student/exams/'.$exam.'/start', $request->all());
    }

    public function examHeartbeat(Request $request, int $exam): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/student/exams/'.$exam.'/heartbeat', $request->all());
    }

    public function examSaveAnswers(Request $request, int $exam): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/student/exams/'.$exam.'/answers', $request->all());
    }

    public function examSubmit(Request $request, int $exam): Response
    {
        return $this->proxyPost($request, 'exam_engine', '/api/v1/student/exams/'.$exam.'/submit', $request->all());
    }

    public function logViolation(Request $request, int $exam): Response
    {
        return $this->proxyPost($request, 'proctoring', '/api/v1/student/exams/'.$exam.'/violations', $request->all());
    }

    public function livekitToken(Request $request, int $attempt): Response
    {
        return $this->proxyGet(
            $request,
            'proctoring',
            '/api/v1/student/attempts/'.$attempt.'/livekit-token',
            $request->query()
        );
    }

    public function pollSignals(Request $request, int $attempt): Response
    {
        return $this->proxyGet(
            $request,
            'proctoring',
            '/api/v1/student/attempts/'.$attempt.'/signals/poll',
            $request->query()
        );
    }

    public function streamSignal(Request $request, int $attempt): Response
    {
        return $this->proxyPost(
            $request,
            'proctoring',
            '/api/v1/student/attempts/'.$attempt.'/streams/signal',
            $request->all()
        );
    }

    /** Live exam helpers: exam list snippet + proctoring LiveKit config. */
    public function liveExamContext(Request $request): JsonResponse
    {
        $examId = (int) $request->integer('exam_id');

        $livekit = $this->safeCall(
            fn () => $this->downstream->get('proctoring', '/api/v1/livekit/config', $this->bearer($request))
        );

        $examList = $examId > 0
            ? $this->safeCall(
                fn () => $this->downstream->get('exam_engine', '/api/v1/student/exams', $this->bearer($request), [
                    'per_page' => 100,
                ])
            )
            : ['status' => 200, 'body' => null];

        return $this->jsonAggregate([
            'exam_id' => $examId ?: null,
            'exams' => ($examList['status'] ?? 500) === 200 ? ($examList['body'] ?? null) : null,
            'exams_error' => ($examList['status'] ?? 500) !== 200 ? ($examList['body'] ?? null) : null,
            'livekit' => ($livekit['status'] ?? 500) === 200 ? ($livekit['body'] ?? null) : null,
            'livekit_error' => ($livekit['status'] ?? 500) !== 200 ? ($livekit['body'] ?? null) : null,
        ]);
    }
}
