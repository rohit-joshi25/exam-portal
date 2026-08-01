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
            ]);
        }

        $items = $body['notifications'] ?? $body['data'] ?? [];

        return view('student.notifications', [
            'notifications' => web_collect(is_array($items) ? $items : []),
            'loadError' => null,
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

    public function markAsRead(Request $request): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/mark-all-read');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Notifications marked as read.');
    }
}
