<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class NotificationController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/notifications', $request->query());
            $items = $body['data'] ?? $body['notifications'] ?? [];
        } catch (RuntimeException $e) {
            return view('admin.notifications', [
                'notifications' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('admin.notifications', [
            'notifications' => web_collect(is_array($items) ? $items : []),
            'loadError' => null,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/notifications/unread-count');
            $count = (int) ($body['count'] ?? $body['unread_count'] ?? 0);
        } catch (RuntimeException) {
            $count = 0;
        }

        return response()->json(['count' => $count, 'unread' => $count]);
    }

    public function markAsRead(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/mark-all-read');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notifications marked as read.');
    }

    public function markSingleAsRead(Request $request, int $notification): JsonResponse|RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/read');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'id' => $notification]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markSingleAsUnread(Request $request, int $notification): JsonResponse|RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/unread');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'id' => $notification]);
        }

        return back()->with('success', 'Notification marked as unread.');
    }

    public function destroy(Request $request, int $notification): JsonResponse|RedirectResponse
    {
        try {
            $this->bffDelete($request, '/api/v1/notifications/'.$notification);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'id' => $notification]);
        }

        return back()->with('success', 'Notification deleted.');
    }

    public function updateSoundPreference(Request $request): JsonResponse
    {
        // Sound prefs are student-inbox only on notification-service for now.
        return response()->json(['success' => true, 'enabled' => (bool) $request->boolean('enabled', true)]);
    }

    public function readAndRedirect(Request $request, int $notification): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/notifications/'.$notification.'/read');
        } catch (RuntimeException) {
            // still redirect to inbox
        }

        return redirect()->route('admin.notifications');
    }
}
