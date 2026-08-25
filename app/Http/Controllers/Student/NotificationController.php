<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\NotificationServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Notification;
use App\Models\NotificationSoundPreference;
use App\Services\Notification\NotificationServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationServiceClient $notifications,
    ) {}

    private function ensureOwner(Notification $notification): void
    {
        if (
            $notification->notifiable_id !== Auth::id() ||
            $notification->notifiable_type !== get_class(Auth::user())
        ) {
            abort(403);
        }
    }

    public function index(Request $request)
    {
        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentList(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    [
                        'page' => $request->query('page'),
                        'per_page' => 15,
                    ],
                );
                $this->syncStudentTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $rows = collect($result['body']['notifications'] ?? [])
                        ->map(fn (array $row): Notification => $this->hydrateNotification($row));

                    $examIds = $rows->pluck('data.exam_id')->filter()->unique()->all();
                    $exams = Exam::with('schedule')->whereIn('id', $examIds)->get()->keyBy('id');

                    $filtered = $rows->filter(function (Notification $notification) use ($exams) {
                        if ($notification->type !== 'exam') {
                            return true;
                        }
                        $examId = $notification->data['exam_id'] ?? null;
                        if (! $examId || ! isset($exams[$examId])) {
                            return true;
                        }

                        return ! $exams[$examId]->isExpired();
                    })->values();

                    $meta = $result['body']['meta'] ?? [];
                    $notifications = new LengthAwarePaginator(
                        $filtered,
                        (int) ($meta['total'] ?? $filtered->count()),
                        (int) ($meta['per_page'] ?? 15),
                        (int) ($meta['current_page'] ?? 1),
                        ['path' => $request->url(), 'query' => $request->query()],
                    );

                    return view('student.notifications', compact('notifications', 'exams'));
                }
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service unavailable for student inbox, using Eloquent', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $allNotifications = Notification::where('notifiable_id', Auth::id())
            ->where('notifiable_type', get_class(Auth::user()))
            ->latest()
            ->get();

        $examIds = $allNotifications->pluck('data.exam_id')->filter()->unique()->toArray();
        $exams = Exam::with('schedule')
            ->whereIn('id', $examIds)
            ->get()
            ->keyBy('id');

        $filteredNotifications = $allNotifications->filter(function ($notification) use ($exams) {
            if ($notification->type !== 'exam') {
                return true;
            }
            $examId = $notification->data['exam_id'] ?? null;
            if (! $examId || ! isset($exams[$examId])) {
                return true;
            }

            return ! $exams[$examId]->isExpired();
        });

        $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage('page');
        $currentPageItems = $filteredNotifications->slice(($currentPage - 1) * $perPage, $perPage);
        $notifications = new LengthAwarePaginator($currentPageItems, $filteredNotifications->count(), $perPage, $currentPage, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);

        return view('student.notifications', compact('notifications', 'exams'));
    }

    public function markAsRead(Request $request)
    {
        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentMarkAllRead(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                );
                $this->syncStudentTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'All notifications marked as read.');
                }
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service mark-all-read failed, using Eloquent', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Notification::where('notifiable_id', Auth::id())
            ->where('notifiable_type', get_class(Auth::user()))
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function readAndRedirect(Request $request, Notification $notification)
    {
        $this->ensureOwner($notification);

        if (! $notification->is_read) {
            if ($this->notifications->isEnabled()) {
                try {
                    $result = $this->notifications->studentMarkRead(
                        $request->session()->get('student_auth_token'),
                        $request->session()->get('student_refresh_token'),
                        (int) $notification->id,
                    );
                    $this->syncStudentTokens($request, $result);
                } catch (NotificationServiceException $e) {
                    Log::warning('Notification service mark-read failed', ['message' => $e->getMessage()]);
                    $notification->update(['is_read' => 1]);
                }
            } else {
                $notification->update(['is_read' => 1]);
            }
        }

        if (isset($notification->data['exam_id'])) {
            return redirect()->route('student.exams.live', $notification->data['exam_id']);
        }

        return redirect()->route('student.notifications');
    }

    public function markSingleAsRead(Request $request, Notification $notification)
    {
        $this->ensureOwner($notification);

        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentMarkRead(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    (int) $notification->id,
                );
                $this->syncStudentTokens($request, $result);
                if (($result['status'] ?? 500) === 200) {
                    return back()->with('success', 'Notification marked as read.');
                }
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service mark-read failed, using Eloquent', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $notification->update(['is_read' => 1]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markSingleAsUnread(Request $request, Notification $notification)
    {
        $this->ensureOwner($notification);

        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentMarkUnread(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    (int) $notification->id,
                );
                $this->syncStudentTokens($request, $result);
                if (($result['status'] ?? 500) === 200) {
                    return back()->with('success', 'Notification marked as unread.');
                }
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service mark-unread failed, using Eloquent', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $notification->update(['is_read' => 0]);

        return back()->with('success', 'Notification marked as unread.');
    }

    public function destroy(Notification $notification)
    {
        $this->ensureOwner($notification);
        $notification->delete();

        return back()->with('success', 'Notification deleted successfully.');
    }

    public function unreadCount(Request $request)
    {
        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentUnreadCount(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                );
                $this->syncStudentTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return response()->json(['count' => (int) ($result['body']['unread'] ?? 0)]);
                }
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service unread-count failed, using Eloquent', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $count = Notification::where('notifiable_id', Auth::id())
            ->where('notifiable_type', get_class(Auth::user()))
            ->where('is_read', 0)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function updateSoundPreference(Request $request)
    {
        $validated = $request->validate([
            'tone' => ['required', 'string', 'in:chime,alert,bell,pop,custom,silent'],
            'custom_sound' => ['nullable', 'file', 'mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/mp3,audio/webm', 'max:512'],
            'remove_custom_sound' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $preference = $user->notificationSoundPreference()->firstOrCreate([], ['tone' => 'chime']);
        $removeCustomSound = (bool) ($validated['remove_custom_sound'] ?? false);

        if ($removeCustomSound) {
            $this->deleteCustomSound($preference);
        }

        if ($request->hasFile('custom_sound')) {
            $this->deleteCustomSound($preference);
            $schoolId = (int) ($user->school_id ?? 0);
            $path = $schoolId > 0
                ? store_admin_upload($request->file('custom_sound'), $schoolId, 'students/notification-ringtones')
                : $request->file('custom_sound')->store('students/notification-ringtones', 'public');
            $preference->custom_sound_path = $path;
            $preference->custom_sound_name = $request->file('custom_sound')->getClientOriginalName();
        }

        if (($validated['tone'] ?? null) === 'custom' && ! $preference->custom_sound_path) {
            return response()->json(['message' => 'Upload a custom ringtone first.'], 422);
        }

        $preference->tone = $validated['tone'];
        $preference->save();

        if ($this->notifications->isEnabled()) {
            try {
                $result = $this->notifications->studentSoundUpdate(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    [
                        'tone' => $preference->tone,
                        'custom_sound_path' => $preference->custom_sound_path,
                        'custom_sound_name' => $preference->custom_sound_name,
                    ],
                );
                $this->syncStudentTokens($request, $result);
            } catch (NotificationServiceException $e) {
                Log::warning('Notification service sound preference sync failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'message' => 'Notification ringtone updated successfully.',
            'preference' => [
                'tone' => $preference->tone,
                'custom_sound_name' => $preference->custom_sound_name,
                'custom_sound_url' => $preference->custom_sound_url,
            ],
        ]);
    }

    private function deleteCustomSound(NotificationSoundPreference $preference): void
    {
        if ($preference->custom_sound_path) {
            Storage::disk('public')->delete($preference->custom_sound_path);
        }

        $preference->custom_sound_path = null;
        $preference->custom_sound_name = null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateNotification(array $row): Notification
    {
        $model = new Notification;
        $model->forceFill([
            'id' => (int) ($row['id'] ?? 0),
            'notifiable_id' => (int) ($row['notifiable_id'] ?? Auth::id()),
            'notifiable_type' => (string) ($row['notifiable_type'] ?? get_class(Auth::user())),
            'title' => (string) ($row['title'] ?? ''),
            'message' => $row['message'] ?? null,
            'type' => $row['type'] ?? null,
            'data' => is_array($row['data'] ?? null) ? $row['data'] : [],
            'is_read' => (bool) ($row['is_read'] ?? false),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ]);
        $model->exists = true;

        return $model;
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
