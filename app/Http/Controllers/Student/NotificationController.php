<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Notification;
use App\Models\NotificationSoundPreference;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class NotificationController extends Controller
{
    public function __construct(
        private readonly StudentServiceClient $students,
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
        try {
            $result = $this->students->listNotifications(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                ['page' => $request->query('page'), 'per_page' => 15],
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                $meta = $body['meta'] ?? [];
                $items = collect($body['data'] ?? [])->map(fn (array $row) => (new Notification)->newFromBuilder($row));
                $exams = collect($body['exams'] ?? [])->map(fn (array $row) => exam_from_micro_row($row))->keyBy('id');

                $notifications = new LengthAwarePaginator(
                    $items,
                    (int) ($meta['total'] ?? $items->count()),
                    (int) ($meta['per_page'] ?? 15),
                    (int) ($meta['current_page'] ?? 1),
                    ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page'],
                );

                return view('student.notifications', compact('notifications', 'exams'));
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for notifications', ['message' => $e->getMessage()]);
        }

        $allNotifications = Notification::where('notifiable_id', Auth::id())
            ->where('notifiable_type', get_class(Auth::user()))
            ->latest()
            ->get();

        $examIds = $allNotifications->pluck('data.exam_id')->filter()->unique()->toArray();
        $exams = Exam::with('schedule')->whereIn('id', $examIds)->get()->keyBy('id');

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
        try {
            $result = $this->students->markAllNotificationsRead(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncStudentRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) === 200) {
                return back()->with('success', 'All notifications marked as read.');
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for mark-all-read', ['message' => $e->getMessage()]);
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

        try {
            $this->students->markNotificationRead(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $notification->id,
            );
        } catch (StudentServiceException $e) {
            if (! $notification->is_read) {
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

        try {
            $result = $this->students->markNotificationRead(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $notification->id,
            );
            $this->syncStudentRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) === 200) {
                return back()->with('success', 'Notification marked as read.');
            }
        } catch (StudentServiceException $e) {
            // fall through
        }

        $notification->update(['is_read' => 1]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markSingleAsUnread(Request $request, Notification $notification)
    {
        $this->ensureOwner($notification);

        try {
            $result = $this->students->markNotificationUnread(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $notification->id,
            );
            $this->syncStudentRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) === 200) {
                return back()->with('success', 'Notification marked as unread.');
            }
        } catch (StudentServiceException $e) {
            // fall through
        }

        $notification->update(['is_read' => 0]);

        return back()->with('success', 'Notification marked as unread.');
    }

    public function destroy(Request $request, Notification $notification)
    {
        $this->ensureOwner($notification);

        try {
            $result = $this->students->deleteNotification(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (int) $notification->id,
            );
            $this->syncStudentRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) === 200) {
                return back()->with('success', 'Notification deleted successfully.');
            }
        } catch (StudentServiceException $e) {
            // fall through
        }

        $notification->delete();

        return back()->with('success', 'Notification deleted successfully.');
    }

    public function unreadCount(Request $request)
    {
        try {
            $result = $this->students->unreadNotificationCount(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncStudentRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) === 200) {
                return response()->json(['count' => (int) ($result['body']['count'] ?? 0)]);
            }
        } catch (StudentServiceException $e) {
            // fall through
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

        try {
            $fields = [
                'tone' => $validated['tone'],
                'remove_custom_sound' => ($validated['remove_custom_sound'] ?? false) ? '1' : '0',
            ];
            $result = $this->students->updateSoundPreference(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $fields,
                $request->file('custom_sound'),
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $preference = $result['body']['preference'] ?? [];

                return response()->json([
                    'message' => $result['body']['message'] ?? 'Notification ringtone updated successfully.',
                    'preference' => [
                        'tone' => $preference['tone'] ?? $validated['tone'],
                        'custom_sound_name' => $preference['custom_sound_name'] ?? null,
                        'custom_sound_url' => isset($preference['custom_sound_path'])
                            ? public_storage_url($preference['custom_sound_path'])
                            : ($preference['custom_sound_url'] ?? null),
                    ],
                ]);
            }

            if (($result['status'] ?? 0) === 422) {
                return response()->json([
                    'message' => $result['body']['message'] ?? 'Unable to update ringtone.',
                ], 422);
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for sound preference', ['message' => $e->getMessage()]);
        }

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
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
