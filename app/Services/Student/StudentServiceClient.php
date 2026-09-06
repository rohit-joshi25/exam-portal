<?php

namespace App\Services\Student;

use App\Exceptions\StudentServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StudentServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.student.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    // --- Admin students ---

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListStudents(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/admin/students', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShowStudent(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/admin/students/{$id}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminNextAdmissionNumber(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/admin/students/next-admission-number', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateStudent(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/admin/students', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateStudent(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPut("/api/v1/admin/students/{$id}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminDeleteStudent(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentDelete("/api/v1/admin/students/{$id}", $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminApplyProfile(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/admin/students/{$id}/profile", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkProfiles(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/admin/students/bulk-profiles', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBatchGrade(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/admin/students/batch-grade', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkImport(?string $token, ?string $refreshToken, UploadedFile $file): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            function (string $accessToken) use ($file): Response {
                try {
                    return $this->request()
                        ->withToken($accessToken)
                        ->attach(
                            'file',
                            file_get_contents($file->getRealPath()),
                            $file->getClientOriginalName()
                        )
                        ->post("{$this->baseUrl()}/api/v1/admin/students/bulk-import");
                } catch (ConnectionException $e) {
                    Log::error('Student service unreachable', ['path' => '/api/v1/admin/students/bulk-import', 'message' => $e->getMessage()]);
                    throw new StudentServiceException('Student service is unavailable.');
                }
            }
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminResetPassword(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/admin/students/{$id}/password/reset", $data, $accessToken)
        );
    }

    // --- Admin elearning ---

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListElearning(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/admin/elearning', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShowElearning(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/admin/elearning/{$id}", [], $accessToken)
        );
    }

    /**
     * Multipart create (pdf_file / video_file optional).
     *
     * @param  array<string, mixed>  $fields
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateElearning(
        ?string $token,
        ?string $refreshToken,
        array $fields,
        ?UploadedFile $pdfFile = null,
        ?UploadedFile $videoFile = null,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            function (string $accessToken) use ($fields, $pdfFile, $videoFile): Response {
                try {
                    $client = $this->request()->withToken($accessToken);
                    if ($pdfFile !== null) {
                        $client = $client->attach(
                            'pdf_file',
                            file_get_contents($pdfFile->getRealPath()),
                            $pdfFile->getClientOriginalName()
                        );
                    }
                    if ($videoFile !== null) {
                        $client = $client->attach(
                            'video_file',
                            file_get_contents($videoFile->getRealPath()),
                            $videoFile->getClientOriginalName()
                        );
                    }

                    return $client->post("{$this->baseUrl()}/api/v1/admin/elearning", $fields);
                } catch (ConnectionException $e) {
                    Log::error('Student service unreachable', ['path' => '/api/v1/admin/elearning', 'message' => $e->getMessage()]);
                    throw new StudentServiceException('Student service is unavailable.');
                }
            }
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateElearning(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPut("/api/v1/admin/elearning/{$id}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminDeleteElearning(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentDelete("/api/v1/admin/elearning/{$id}", $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminElearningDownloadUrl(?string $token, ?string $refreshToken, int $id, string $kind = 'pdf'): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet(
                "/api/v1/admin/elearning/{$id}/download-url",
                ['kind' => $kind],
                $accessToken
            )
        );
    }

    // --- Superadmin ---

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminListStudents(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/superadmin/students', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminShowStudent(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/superadmin/students/{$id}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminToggleStatus(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/superadmin/students/{$id}/toggle-status", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminTransfer(?string $token, ?string $refreshToken, int $id, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/superadmin/students/{$id}/transfer", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminBulkAction(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/superadmin/students/bulk-action', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminDeleteStudent(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentDelete("/api/v1/superadmin/students/{$id}", $accessToken)
        );
    }

    // --- Student actor ---

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentProfile(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/profile', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUpdateProfile(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPut('/api/v1/student/profile', $data, $accessToken)
        );
    }

    /**
     * Multipart photo upload to student-service (POST — PHP does not populate files on PUT).
     *
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUploadProfilePhoto(?string $token, ?string $refreshToken, UploadedFile $photo): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            function (string $accessToken) use ($photo): Response {
                try {
                    return $this->request()
                        ->withToken($accessToken)
                        ->attach(
                            'photo',
                            file_get_contents($photo->getRealPath()),
                            $photo->getClientOriginalName(),
                            ['Content-Type' => $photo->getMimeType() ?: 'application/octet-stream']
                        )
                        ->post("{$this->baseUrl()}/api/v1/student/profile/photo");
                } catch (ConnectionException $e) {
                    Log::error('Student service unreachable', [
                        'path' => '/api/v1/student/profile/photo',
                        'message' => $e->getMessage(),
                    ]);
                    throw new StudentServiceException('Student service is unavailable.');
                }
            }
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentInstructions(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/instructions', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentDashboard(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/dashboard', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentElearningClasses(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/elearning', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentElearningLessons(?string $token, ?string $refreshToken, string $class): array
    {
        $class = rawurlencode($class);

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/student/elearning/classes/{$class}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentElearningDownloadUrl(?string $token, ?string $refreshToken, int $id, string $kind = 'pdf'): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet(
                "/api/v1/student/elearning/{$id}/download-url",
                ['kind' => $kind],
                $accessToken
            )
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentResults(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/results', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentExamHistory(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/exams/history', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentResultShow(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/student/results/{$attemptId}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentMarksheet(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet("/api/v1/student/results/{$attemptId}/marksheet", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotifications(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/notifications', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotificationsUnreadCount(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/notifications/unread-count', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotificationsMarkAllRead(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/student/notifications/mark-all-read', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotificationRead(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/student/notifications/{$id}/read", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotificationUnread(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost("/api/v1/student/notifications/{$id}/unread", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentNotificationDelete(?string $token, ?string $refreshToken, int $id): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentDelete("/api/v1/student/notifications/{$id}", $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentSoundPreference(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentGet('/api/v1/student/notifications/sound-preference', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentUpdateSoundPreference(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->studentPost('/api/v1/student/notifications/sound-preference', $data, $accessToken)
        );
    }

    // --- Compatibility aliases (development callers) ---

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function dashboard(?string $token, ?string $refreshToken): array
    {
        return $this->studentDashboard($token, $refreshToken);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function profile(?string $token, ?string $refreshToken): array
    {
        return $this->studentProfile($token, $refreshToken);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function instructions(?string $token, ?string $refreshToken): array
    {
        return $this->studentInstructions($token, $refreshToken);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listNotifications(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->studentNotifications($token, $refreshToken, $query);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function unreadNotificationCount(?string $token, ?string $refreshToken): array
    {
        return $this->studentNotificationsUnreadCount($token, $refreshToken);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markAllNotificationsRead(?string $token, ?string $refreshToken): array
    {
        return $this->studentNotificationsMarkAllRead($token, $refreshToken);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markNotificationRead(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->studentNotificationRead($token, $refreshToken, $notificationId);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markNotificationUnread(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->studentNotificationUnread($token, $refreshToken, $notificationId);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function deleteNotification(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->studentNotificationDelete($token, $refreshToken, $notificationId);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function elearningIndex(?string $token, ?string $refreshToken): array
    {
        return $this->studentElearningClasses($token, $refreshToken);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function elearningClass(?string $token, ?string $refreshToken, string $class): array
    {
        return $this->studentElearningLessons($token, $refreshToken, $class);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function examHistory(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->studentExamHistory($token, $refreshToken, $query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function results(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->studentResults($token, $refreshToken, $query);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function result(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->studentResultShow($token, $refreshToken, $attemptId);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function marksheet(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->studentMarksheet($token, $refreshToken, $attemptId);
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function soundPreference(?string $token, ?string $refreshToken): array
    {
        return $this->studentSoundPreference($token, $refreshToken);
    }

    /**
     * Multipart-capable sound preference update (custom ringtone upload).
     *
     * @param  array<string, mixed>  $fields
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSoundPreference(
        ?string $token,
        ?string $refreshToken,
        array $fields,
        ?UploadedFile $customSound = null,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            function (string $accessToken) use ($fields, $customSound): Response {
                try {
                    $client = $this->request()->withToken($accessToken);
                    if ($customSound) {
                        $client = $client->attach(
                            'custom_sound',
                            file_get_contents($customSound->getRealPath()),
                            $customSound->getClientOriginalName(),
                        );
                    }

                    return $client->post(
                        "{$this->baseUrl()}/api/v1/student/notifications/sound-preference",
                        $fields
                    );
                } catch (ConnectionException $e) {
                    Log::error('Student service unreachable', [
                        'path' => '/api/v1/student/notifications/sound-preference',
                        'message' => $e->getMessage(),
                    ]);
                    throw new StudentServiceException('Student service is unavailable.');
                }
            }
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminApplyStudentProfile(?string $token, ?string $refreshToken, int $studentId, array $data): array
    {
        return $this->adminApplyProfile($token, $refreshToken, $studentId, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkApplyProfiles(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->adminBulkProfiles($token, $refreshToken, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBatchUpdateGrade(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->adminBatchGrade($token, $refreshToken, $data);
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.student.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function studentGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function studentPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function studentPut(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    private function studentDelete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.student.internal_service_key', '');

        if ($key === '') {
            throw new StudentServiceException('Student internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        if (filter_var(config('services.student.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.student.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

        $serviceName = (string) config('services.student.service_name', 'student-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'student');

        if ($baseUrl === null || $baseUrl === '') {
            throw new StudentServiceException('Student service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [401, 403, 404, 422, 429], true)) {
            Log::error('Student API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new StudentServiceException('Student service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new StudentServiceException('Auth token missing.');
        }

        $response = $callback($token);
        $result = $this->jsonResult($response);

        if (($result['status'] ?? 0) !== 401 || $refreshToken === null || $refreshToken === '') {
            return $result;
        }

        $refresh = app(\App\Services\Auth\IdentityAuthClient::class)->refreshAccessToken($refreshToken);
        if (($refresh['status'] ?? 0) !== 200 || ! ($refresh['body']['success'] ?? false)) {
            return $result;
        }

        $newAccessToken = (string) ($refresh['body']['token'] ?? '');
        if ($newAccessToken === '') {
            return $result;
        }

        $retryResult = $this->jsonResult($callback($newAccessToken));
        $retryResult['refreshed_token'] = $newAccessToken;
        $retryResult['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retryResult;
    }
}
