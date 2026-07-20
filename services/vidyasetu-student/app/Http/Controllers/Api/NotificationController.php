<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);

        $allNotifications = Notification::query()
            ->where('notifiable_id', $student->id)
            ->where('notifiable_type', User::class)
            ->latest()
            ->get();

        $examIds = $allNotifications->pluck('data.exam_id')->filter()->unique()->values()->all();
        $exams = Exam::query()->with('schedule')->whereIn('id', $examIds)->get()->keyBy('id');

        $filtered = $allNotifications->filter(function (Notification $notification) use ($exams) {
            if ($notification->type !== 'exam') {
                return true;
            }
            $examId = $notification->data['exam_id'] ?? null;
            if (! $examId || ! isset($exams[$examId])) {
                return true;
            }

            return ! $exams[$examId]->isExpired();
        })->values();

        $perPage = min(50, max(1, (int) $request->input('per_page', 15)));
        $page = max(1, (int) $request->input('page', 1));
        $slice = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator($slice, $filtered->count(), $perPage, $page);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'exams' => $exams->values(),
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
        $student = $this->student($request);
        $count = Notification::query()
            ->where('notifiable_id', $student->id)
            ->where('notifiable_type', User::class)
            ->where('is_read', 0)
            ->count();

        return response()->json(['success' => true, 'count' => $count]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $student = $this->student($request);
        Notification::query()
            ->where('notifiable_id', $student->id)
            ->where('notifiable_type', User::class)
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
        $student = $this->student($request);
        $preference = $student->notificationSoundPreference;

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
        $student = $this->student($request);
        $validated = $request->validate([
            'tone' => ['required', 'string', 'in:chime,alert,bell,pop,custom,silent'],
            'custom_sound' => ['nullable', 'file', 'mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/mp3,audio/webm', 'max:512'],
            'remove_custom_sound' => ['nullable', 'boolean'],
        ]);

        $preference = $student->notificationSoundPreference()->firstOrCreate([], ['tone' => 'chime']);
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
            $path = $request->file('custom_sound')->store('students/notification-ringtones', 'public');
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
        $student = $this->student($request);
        if ((int) $notification->notifiable_id !== (int) $student->id || $notification->notifiable_type !== User::class) {
            abort(403);
        }
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
