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

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function dashboard(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/dashboard', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function profile(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/profile', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function instructions(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/instructions', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listNotifications(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/notifications', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function unreadNotificationCount(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/notifications/unread-count', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markAllNotificationsRead(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/student/notifications/mark-all-read', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markNotificationRead(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/student/notifications/{$notificationId}/read", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function markNotificationUnread(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/student/notifications/{$notificationId}/unread", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function deleteNotification(?string $token, ?string $refreshToken, int $notificationId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->delete("/api/v1/student/notifications/{$notificationId}", $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function elearningIndex(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/elearning', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function elearningClass(?string $token, ?string $refreshToken, string $class): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/elearning/classes/'.rawurlencode($class), [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function examHistory(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/exams/history', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function results(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/results', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function result(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/student/results/{$attemptId}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function marksheet(?string $token, ?string $refreshToken, int $attemptId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/student/results/{$attemptId}/marksheet", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function soundPreference(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/student/notifications/sound-preference', [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateSoundPreference(
        ?string $token,
        ?string $refreshToken,
        array $fields,
        ?UploadedFile $customSound = null,
    ): array {
        return $this->withRefresh(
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

                    $response = $client->post("{$this->baseUrl()}/api/v1/student/notifications/sound-preference", $fields);
                    error_log(sprintf('[student-client] /api/v1/student/notifications/sound-preference -> %d', $response->status()));

                    return $response;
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
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListStudents(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/students', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminNextAdmissionNumber(?string $token, ?string $refreshToken): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/admin/students/next-admission-number', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShowStudent(?string $token, ?string $refreshToken, int $studentId): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/admin/students/{$studentId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateStudent(?string $token, ?string $refreshToken, int $studentId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->put("/api/v1/admin/students/{$studentId}", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminApplyStudentProfile(?string $token, ?string $refreshToken, int $studentId, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post("/api/v1/admin/students/{$studentId}/profile", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkApplyProfiles(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/admin/students/bulk-profiles', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBatchUpdateGrade(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->withRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->post('/api/v1/admin/students/batch-grade', $data, $accessToken)
        );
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
    private function get(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            $response = $client->get("{$this->baseUrl()}{$path}", $query);
            error_log(sprintf('[student-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            $response = $client->post("{$this->baseUrl()}{$path}", $data);
            error_log(sprintf('[student-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function put(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            $response = $client->put("{$this->baseUrl()}{$path}", $data);
            error_log(sprintf('[student-client] %s -> %d', $path, $response->status()));

            return $response;
        } catch (ConnectionException $e) {
            Log::error('Student service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new StudentServiceException('Student service is unavailable.');
        }
    }

    private function delete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token) {
                $client = $client->withToken($token);
            }

            $response = $client->delete("{$this->baseUrl()}{$path}");
            error_log(sprintf('[student-client] %s -> %d', $path, $response->status()));

            return $response;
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
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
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
    private function withRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new StudentServiceException('Auth token missing.');
        }

        $result = $this->jsonResult($callback($token));
        if (($result['status'] ?? 0) !== 401 || ! $refreshToken) {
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

        $retry = $this->jsonResult($callback($newAccessToken));
        $retry['refreshed_token'] = $newAccessToken;
        $retry['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retry;
    }
}
