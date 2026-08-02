<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Notification;
use App\Models\NotificationSoundPreference;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        [$id, $type] = $this->notifiable($request);

        $query = Notification::query()
            ->where('notifiable_id', $id)
            ->where('notifiable_type', $type)
            ->latest();

        $perPage = min(50, max(1, (int) $request->input('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'exams' => [],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        [$id, $type] = $this->notifiable($request);

        $count = Notification::query()
            ->where('notifiable_id', $id)
            ->where('notifiable_type', $type)
            ->where('is_read', 0)
            ->count();

        return response()->json(['success' => true, 'count' => $count]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        [$id, $type] = $this->notifiable($request);

        Notification::query()
            ->where('notifiable_id', $id)
            ->where('notifiable_type', $type)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        $this->ensureOwner($request, $notification);
        $notification->update(['is_read' => 1]);

        return response()->json(['success' => true, 'notification' => $notification->fresh()]);
    }

    public function markUnread(Request $request, Notification $notification): JsonResponse
    {
        $this->ensureOwner($request, $notification);
        $notification->update(['is_read' => 0]);

        return response()->json(['success' => true, 'notification' => $notification->fresh()]);
    }

    public function destroy(Request $request, Notification $notification): JsonResponse
    {
        $this->ensureOwner($request, $notification);
        $notification->delete();

        return response()->json(['success' => true, 'message' => 'Notification deleted successfully.']);
    }

    public function soundPreference(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        $preference = $actor->notificationSoundPreference;

        return response()->json([
            'success' => true,
            'preference' => [
                'tone' => $preference?->tone ?: 'chime',
                'custom_sound_name' => $preference?->custom_sound_name,
                'custom_sound_url' => $preference?->custom_sound_path
                    ? Storage::disk('public')->url($preference->custom_sound_path)
                    : null,
            ],
        ]);
    }

    public function updateSoundPreference(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        $validated = $request->validate([
            'tone' => ['required', 'string', 'in:chime,alert,bell,pop,custom,silent'],
            'custom_sound' => ['nullable', 'file', 'mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/mp3,audio/webm', 'max:512'],
            'remove_custom_sound' => ['nullable', 'boolean'],
        ]);

        /** @var NotificationSoundPreference $preference */
        $preference = $actor->notificationSoundPreference()->firstOrCreate([], ['tone' => 'chime']);
        $removeCustomSound = (bool) ($validated['remove_custom_sound'] ?? false);

        if ($removeCustomSound && $preference->custom_sound_path) {
            Storage::disk('public')->delete($preference->custom_sound_path);
            $preference->custom_sound_path = null;
            $preference->custom_sound_name = null;
        }

        if ($request->hasFile('custom_sound')) {
            if ($preference->custom_sound_path) {
                Storage::disk('public')->delete($preference->custom_sound_path);
            }
            $path = $request->file('custom_sound')->store('notification-ringtones', 'public');
            $preference->custom_sound_path = $path;
            $preference->custom_sound_name = $request->file('custom_sound')->getClientOriginalName();
        }

        if (($validated['tone'] ?? null) === 'custom' && ! $preference->custom_sound_path) {
            return response()->json(['success' => false, 'message' => 'Upload a custom ringtone first.'], 422);
        }

        $preference->tone = $validated['tone'];
        $preference->save();

        return response()->json([
            'success' => true,
            'message' => 'Notification ringtone updated successfully.',
            'preference' => [
                'tone' => $preference->tone,
                'custom_sound_name' => $preference->custom_sound_name,
                'custom_sound_path' => $preference->custom_sound_path,
            ],
        ]);
    }

    private function ensureOwner(Request $request, Notification $notification): void
    {
        [$id, $type] = $this->notifiable($request);
        if ((int) $notification->notifiable_id !== $id || $notification->notifiable_type !== $type) {
            abort(403);
        }
    }

    /**
     * @return array{0:int,1:string}
     */
    private function notifiable(Request $request): array
    {
        $actor = $this->actor($request);
        $role = (string) $request->attributes->get('auth_actor');

        $type = match ($role) {
            'student' => (string) config('notification.notifiable_types.student'),
            'admin' => (string) config('notification.notifiable_types.admin'),
            'superadmin' => (string) config('notification.notifiable_types.superadmin'),
            default => get_class($actor),
        };

        return [(int) $actor->getKey(), $type];
    }

    private function actor(Request $request): User|Admin|SuperAdmin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Model, 403);

        return $user;
    }
}
