<?php

namespace App\Services;

use App\Exceptions\StudentServiceException;
use App\Models\Exam;
use App\Models\Notification;
use App\Models\NotificationSoundPreference;
use App\Models\User;
use App\Services\Student\StudentServiceClient;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class NotificationDropdownService
{
    public function __construct(
        private readonly StudentServiceClient $students,
    ) {}

    public function getDropdownData(Authenticatable $user, string $routeName, bool $filterExpiredStudentExams = false): array
    {
        if ($filterExpiredStudentExams && $user instanceof User && $user->role === 'student') {
            $microData = $this->getStudentDropdownFromMicro($user, $routeName);
            if ($microData !== null) {
                return $microData;
            }

            return $this->getEmptyDropdownData();
        }

        $notificationsQuery = Notification::where('notifiable_id', $user->getAuthIdentifier())
            ->where('notifiable_type', get_class($user))
            ->latest();

        $notifications = (clone $notificationsQuery)->take(8)->get();
        $unreadCount = (clone $notificationsQuery)->where('is_read', 0)->count();

        $previewItems = $filterExpiredStudentExams
            ? $this->buildStudentPreviewItems($notifications, $routeName)
            : $this->buildPreviewItems($notifications->take(5), $routeName);

        return [
            'unreadNotificationsCount' => $unreadCount,
            'notificationPreviewItems' => $previewItems,
            'notificationSoundPreference' => $this->getSoundPreferenceData($user),
        ];
    }

    public function getEmptyDropdownData(): array
    {
        return [
            'unreadNotificationsCount' => 0,
            'notificationPreviewItems' => collect(),
            'notificationSoundPreference' => $this->getDefaultSoundPreferenceData(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getStudentDropdownFromMicro(User $user, string $routeName): ?array
    {
        $token = session('student_auth_token');
        $refreshToken = session('student_refresh_token');
        if (! $token) {
            return null;
        }

        try {
            $listResult = $this->students->listNotifications($token, $refreshToken, ['per_page' => 8, 'page' => 1]);
            $this->syncStudentTokens($listResult);

            if (($listResult['status'] ?? 500) !== 200 || ! ($listResult['body']['success'] ?? false)) {
                return null;
            }

            $unreadResult = $this->students->unreadNotificationCount(
                session('student_auth_token'),
                session('student_refresh_token'),
            );
            $this->syncStudentTokens($unreadResult);

            $soundResult = $this->students->soundPreference(
                session('student_auth_token'),
                session('student_refresh_token'),
            );
            $this->syncStudentTokens($soundResult);

            $items = collect($listResult['body']['data'] ?? [])->map(fn (array $row) => (new Notification)->newFromBuilder($row));
            $exams = collect($listResult['body']['exams'] ?? [])->map(fn (array $row) => exam_from_micro_row($row))->keyBy('id');

            $filtered = $items->filter(function (Notification $notification) use ($exams) {
                if ($notification->type !== 'exam') {
                    return true;
                }
                $examId = $notification->data['exam_id'] ?? null;
                if (! $examId || ! isset($exams[$examId])) {
                    return true;
                }

                return ! $exams[$examId]->isExpired();
            })->take(5)->values();

            $previewItems = $filtered->map(fn (Notification $notification) => $this->transformNotification($notification, $routeName));

            $preference = ($soundResult['status'] ?? 500) === 200
                ? ($soundResult['body']['preference'] ?? [])
                : [];

            return [
                'unreadNotificationsCount' => (int) ($unreadResult['body']['count'] ?? 0),
                'notificationPreviewItems' => $previewItems,
                'notificationSoundPreference' => [
                    'tone' => $preference['tone'] ?? 'chime',
                    'custom_sound_name' => $preference['custom_sound_name'] ?? null,
                    'custom_sound_url' => $preference['custom_sound_url'] ?? null,
                ],
            ];
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for notification dropdown', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentTokens(array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            session(['student_auth_token' => $result['refreshed_token']]);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            session(['student_refresh_token' => $result['refreshed_refresh_token']]);
        }
    }

    private function getSoundPreferenceData(Authenticatable $user): array
    {
        $preference = $user->notificationSoundPreference;

        if (!$preference instanceof NotificationSoundPreference) {
            return $this->getDefaultSoundPreferenceData();
        }

        return [
            'tone' => $preference->tone ?: 'chime',
            'custom_sound_name' => $preference->custom_sound_name,
            'custom_sound_url' => $preference->custom_sound_url,
        ];
    }

    private function getDefaultSoundPreferenceData(): array
    {
        return [
            'tone' => 'chime',
            'custom_sound_name' => null,
            'custom_sound_url' => null,
        ];
    }

    private function buildStudentPreviewItems(Collection $notifications, string $routeName): Collection
    {
        if ($notifications->isEmpty()) {
            return collect();
        }

        $examIds = $notifications->pluck('data.exam_id')->filter()->unique()->toArray();
        $exams = Exam::with('schedule')->whereIn('id', $examIds)->get()->keyBy('id');

        return $notifications
            ->filter(function (Notification $notification) use ($exams) {
                if ($notification->type !== 'exam') {
                    return true;
                }

                $examId = $notification->data['exam_id'] ?? null;

                if (!$examId || !isset($exams[$examId])) {
                    return true;
                }

                return !$exams[$examId]->isExpired();
            })
            ->take(5)
            ->values()
            ->map(fn (Notification $notification) => $this->transformNotification($notification, $routeName));
    }

    private function buildPreviewItems(Collection $notifications, string $routeName): Collection
    {
        return $notifications
            ->map(fn (Notification $notification) => $this->transformNotification($notification, $routeName));
    }

    private function transformNotification(Notification $notification, string $routeName): array
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return [
            'id' => $notification->id,
            'title' => $notification->title ?? $data['title'] ?? 'Notification',
            'message' => $notification->message ?? $data['message'] ?? 'You have a new notification.',
            'time' => $notification->created_at?->diffForHumans(),
            'is_read' => (bool) $notification->is_read,
            'url' => route($routeName, $notification->id),
        ];
    }
}
