<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\NotificationSoundPreference;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        $page = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'notifications' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $count = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->where('is_read', false)
            ->count();

        return response()->json(['success' => true, 'unread' => $count]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $student = $this->student($request);
        Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $n = $this->ownNotification($request, $id);
        $n->markAsRead();

        return response()->json(['success' => true, 'notification' => $n->fresh()]);
    }

    public function markUnread(Request $request, int $id): JsonResponse
    {
        $n = $this->ownNotification($request, $id);
        $n->markAsUnread();

        return response()->json(['success' => true, 'notification' => $n->fresh()]);
    }

    public function soundShow(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $pref = NotificationSoundPreference::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->first();

        return response()->json([
            'success' => true,
            'preference' => $pref ?? [
                'tone' => 'chime',
                'custom_sound_path' => null,
                'custom_sound_name' => null,
            ],
        ]);
    }

    public function soundUpdate(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $validated = $request->validate([
            'tone' => ['required', 'string', 'max:50'],
            'custom_sound_path' => ['nullable', 'string', 'max:500'],
            'custom_sound_name' => ['nullable', 'string', 'max:255'],
        ]);

        $pref = NotificationSoundPreference::query()->updateOrCreate(
            [
                'notifiable_type' => User::class,
                'notifiable_id' => $student->id,
            ],
            $validated,
        );

        return response()->json(['success' => true, 'preference' => $pref]);
    }

    private function student(Request $request): User
    {
        /** @var User $user */
        $user = $request->attributes->get('auth_user');

        return $user;
    }

    private function ownNotification(Request $request, int $id): Notification
    {
        $student = $this->student($request);

        return Notification::query()
            ->whereKey($id)
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->firstOrFail();
    }
}
