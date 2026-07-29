<?php

namespace App\Services\Proctoring;

use App\Exceptions\ProctoringServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProctoringServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    public function liveKitConfig(): array
    {
        return $this->jsonResult($this->proctoringGet('/api/v1/livekit/config'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentLogViolation(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/student/exams/{$examId}/violations", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentStreamSignal(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/student/attempts/{$attemptId}/streams/signal", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<int,array<string,mixed>>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentPollSignals(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonArrayResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/student/attempts/{$attemptId}/signals/poll", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentLiveKitToken(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/student/attempts/{$attemptId}/livekit-token", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminLiveMonitor(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/exams/{$examId}/live-monitor", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminRequestStream(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/attempts/{$attemptId}/streams/request", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminViewerSignal(
        ?string $token,
        ?string $refreshToken,
        int $streamId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/streams/{$streamId}/signal", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminPollViewer(
        ?string $token,
        ?string $refreshToken,
        int $streamId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/streams/{$streamId}/poll", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminLiveKitToken(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/attempts/{$attemptId}/livekit-token", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/exams/{$examId}/monitor-blocks", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $blockId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPut("/api/v1/exams/{$examId}/monitor-blocks/{$blockId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminDeleteMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $blockId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringDelete("/api/v1/exams/{$examId}/monitor-blocks/{$blockId}", $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAutoAssignMonitorBlocks(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/exams/{$examId}/monitor-blocks/auto-assign", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminMoveAttemptMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $attemptId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/exams/{$examId}/attempts/{$attemptId}/monitor-block", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminMoveStudentMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $studentId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/exams/{$examId}/students/{$studentId}/monitor-block", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminBulkMoveStudentsMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/exams/{$examId}/students/bulk-monitor-block", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminLiveMonitor(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/superadmin/exams/{$examId}/live-monitor", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminRequestStream(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/attempts/{$attemptId}/streams/request", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminViewerSignal(
        ?string $token,
        ?string $refreshToken,
        int $streamId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/streams/{$streamId}/signal", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminPollViewer(
        ?string $token,
        ?string $refreshToken,
        int $streamId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/superadmin/streams/{$streamId}/poll", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminLiveKitToken(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringGet("/api/v1/superadmin/attempts/{$attemptId}/livekit-token", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminCreateMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/exams/{$examId}/monitor-blocks", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminUpdateMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $blockId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPut("/api/v1/superadmin/exams/{$examId}/monitor-blocks/{$blockId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminDeleteMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $blockId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringDelete("/api/v1/superadmin/exams/{$examId}/monitor-blocks/{$blockId}", $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminAutoAssignMonitorBlocks(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/exams/{$examId}/monitor-blocks/auto-assign", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminMoveAttemptMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $attemptId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/exams/{$examId}/attempts/{$attemptId}/monitor-block", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminMoveStudentMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $studentId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/exams/{$examId}/students/{$studentId}/monitor-block", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminBulkMoveStudentsMonitorBlock(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->proctoringPost("/api/v1/superadmin/exams/{$examId}/students/bulk-monitor-block", $data, $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.proctoring.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function proctoringGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Proctoring service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function proctoringPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Proctoring service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function proctoringPut(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Proctoring service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }
    }

    private function proctoringDelete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
        } catch (ConnectionException $e) {
            Log::error('Proctoring service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.proctoring.internal_service_key', '');

        if ($key === '') {
            throw new ProctoringServiceException('Proctoring internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.proctoring.service_name', 'proctoring-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'proctoring');

        if ($baseUrl === null || $baseUrl === '') {
            throw new ProctoringServiceException('Proctoring service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 409, 422, 429], true)) {
            Log::error('Proctoring API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? [],
        ];
    }

    /**
     * @return array{status:int,body:array<int,array<string,mixed>>}
     */
    private function jsonArrayResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 409, 422, 429], true)) {
            Log::error('Proctoring API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ProctoringServiceException('Proctoring service is unavailable.');
        }

        $body = $response->json();

        return [
            'status' => $response->status(),
            'body' => is_array($body) ? $body : [],
        ];
    }

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function jsonResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new ProctoringServiceException('Auth token missing.');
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

    /**
     * @param  callable(string):Response  $callback
     * @return array{status:int,body:array<int,array<string,mixed>>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    private function jsonArrayResultWithTokenRefresh(?string $token, ?string $refreshToken, callable $callback): array
    {
        if ($token === null || $token === '') {
            throw new ProctoringServiceException('Auth token missing.');
        }

        $response = $callback($token);
        $result = $this->jsonArrayResult($response);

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

        $retryResult = $this->jsonArrayResult($callback($newAccessToken));
        $retryResult['refreshed_token'] = $newAccessToken;
        $retryResult['refreshed_refresh_token'] = (string) ($refresh['body']['refresh_token'] ?? '');

        return $retryResult;
    }
}
