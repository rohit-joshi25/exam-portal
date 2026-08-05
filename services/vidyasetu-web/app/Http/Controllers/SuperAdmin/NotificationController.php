<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('superadmin.notifications', [
            'notifications' => collect(),
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['count' => 0, 'unread' => 0]);
    }

    public function markAsRead(Request $request): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function markSingleAsRead(Request $request, int $notification): JsonResponse
    {
        return response()->json(['success' => true, 'id' => $notification]);
    }

    public function markSingleAsUnread(Request $request, int $notification): JsonResponse
    {
        return response()->json(['success' => true, 'id' => $notification]);
    }

    public function destroy(Request $request, int $notification): JsonResponse
    {
        return response()->json(['success' => true, 'id' => $notification]);
    }

    public function updateSoundPreference(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'enabled' => (bool) $request->boolean('enabled', true)]);
    }

    public function readAndRedirect(Request $request, int $notification): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('superadmin.notifications.index');
    }
}
