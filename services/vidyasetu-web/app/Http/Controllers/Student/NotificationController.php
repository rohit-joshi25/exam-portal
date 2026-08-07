<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class NotificationController extends StudentController
{
    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/notifications', $request->query());
        } catch (RuntimeException $e) {
            return view('student.notifications', [
                'notifications' => collect(),
                'loadError' => $e->getMessage(),
                'soundPreference' => null,
            ]);
        }

        $items = $body['notifications'] ?? $body['data'] ?? [];
        $sound = null;
        try {
            $soundBody = $this->bffGet($request, '/api/v1/notifications/sound-preference');
            $sound = $soundBody['preference'] ?? $soundBody['sound_preference'] ?? $soundBody;
        } catch (RuntimeException) {
            // optional
        }

        return view('student.notifications', [
            'notifications' => web_collect(is_array($items) ? $items : []),
            'loadError' => null,
            'soundPreference' => $sound,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/notifications/unread-count');
            $count = (int) ($body['count'] ?? $body['unread_count'] ?? 0);
        } catch (RuntimeException $e) {
            return response()->json(['count' => 0, 'error' => $e->getMessage()]);
        }

        return response()->json(['count' => $count]);
    }

    public function readAndRedirect(Request $request, int $notification): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/read');
        } catch (RuntimeException) {
            // still redirect to inbox
        }

        return redirect()->route('student.notifications');
    }

    public function markAsRead(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/mark-all-read');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Notifications marked as read.');
    }

    public function markOneRead(Request $request, int $notification): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/read');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markOneUnread(Request $request, int $notification): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/unread');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Notification marked as unread.');
    }

    public function destroy(Request $request, int $notification): RedirectResponse
    {
        $result = $this->bffJson($request, 'delete', '/api/v1/notifications/'.$notification);
        if (($result['status'] ?? 500) >= 400) {
            $message = is_array($result['body'] ?? null)
                ? ($result['body']['message'] ?? 'Unable to delete notification.')
                : 'Unable to delete notification.';

            return back()->with('error', $message);
        }

        return back()->with('success', 'Notification deleted.');
    }

    public function soundPreference(Request $request): JsonResponse
    {
        $result = $this->bffJson($request, 'get', '/api/v1/notifications/sound-preference');

        return response()->json(
            is_array($result['body']) ? $result['body'] : ['success' => false],
            (int) ($result['status'] ?? 500)
        );
    }

    public function updateSoundPreference(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $body = $this->bffPost($request, '/api/v1/notifications/sound-preference', $request->all());
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json($body);
        }

        return back()->with('success', 'Sound preference updated.');
    }
}
