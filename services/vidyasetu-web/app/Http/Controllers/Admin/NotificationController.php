<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.notifications', [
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

    public function readAndRedirect(Request $request, int $notification): RedirectResponse
    {
        return redirect()->route('admin.notifications');
    }
}
