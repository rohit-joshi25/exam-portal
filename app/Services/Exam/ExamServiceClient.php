<?php

namespace App\Services\Exam;

use App\Exceptions\ExamServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExamServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListExams(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet('/api/v1/exams', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentListExams(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet('/api/v1/student/exams', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentListMockExams(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet('/api/v1/student/exams/mock', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateExam(
        ?string $token,
        ?string $refreshToken,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost('/api/v1/exams', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminShowExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet("/api/v1/exams/{$examId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateExamSchedule(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPut("/api/v1/exams/{$examId}/schedule", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminPublishExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/exams/{$examId}/publish", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCloseExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/exams/{$examId}/close", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPut("/api/v1/exams/{$examId}", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminAttachQuestions(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPut("/api/v1/exams/{$examId}/questions", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminListExamSlots(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet("/api/v1/exams/{$examId}/slots", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminCreateExamSlot(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/exams/{$examId}/slots", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminUpdateExamSlot(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $slotId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPut("/api/v1/exams/{$examId}/slots/{$slotId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminDeleteExamSlot(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        int $slotId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examDelete("/api/v1/exams/{$examId}/slots/{$slotId}", $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentStartExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/student/exams/{$examId}/start", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentHeartbeat(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        string $sessionToken,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost(
                "/api/v1/student/exams/{$examId}/heartbeat",
                ['session_token' => $sessionToken],
                $accessToken,
                ['X-Session-Token' => $sessionToken],
            )
        );
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentSubmitExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        string $sessionToken,
        array $answers,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost(
                "/api/v1/student/exams/{$examId}/submit",
                [
                    'session_token' => $sessionToken,
                    'answers' => $answers,
                ],
                $accessToken,
                ['X-Session-Token' => $sessionToken],
            )
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminTerminateAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/attempts/{$attemptId}/terminate", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminForceSubmitAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/attempts/{$attemptId}/force-submit", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function studentSaveExamAnswers(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        string $sessionToken,
        array $answers,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost(
                "/api/v1/student/exams/{$examId}/answers",
                [
                    'session_token' => $sessionToken,
                    'answers' => $answers,
                ],
                $accessToken,
                ['X-Session-Token' => $sessionToken],
            )
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminListExams(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet('/api/v1/superadmin/exams', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminShowExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet("/api/v1/superadmin/exams/{$examId}", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminForceCloseExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/superadmin/exams/{$examId}/force-close", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminExtendAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/attempts/{$attemptId}/extend", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminResetStudentExam(
        ?string $token,
        ?string $refreshToken,
        int $userId,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/students/{$userId}/exams/{$examId}/reset", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminPendingResults(
        ?string $token,
        ?string $refreshToken,
        array $query = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet('/api/v1/results/pending', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminApproveAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/attempts/{$attemptId}/approve", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminRejectAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/attempts/{$attemptId}/reject", [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminGetAnswerKey(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examGet("/api/v1/exams/{$examId}/answer-key", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminPutAnswerKey(
        ?string $token,
        ?string $refreshToken,
        int $examId,
        array $data,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPut("/api/v1/exams/{$examId}/answer-key", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function adminReEvaluateExam(
        ?string $token,
        ?string $refreshToken,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/exams/{$examId}/re-evaluate", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminTerminateAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/superadmin/attempts/{$attemptId}/terminate", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminForceSubmitAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/superadmin/attempts/{$attemptId}/force-submit", $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminExtendAttempt(
        ?string $token,
        ?string $refreshToken,
        int $attemptId,
        array $data = [],
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/superadmin/attempts/{$attemptId}/extend", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function superAdminResetStudentExam(
        ?string $token,
        ?string $refreshToken,
        int $userId,
        int $examId,
    ): array {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->examPost("/api/v1/superadmin/students/{$userId}/exams/{$examId}/reset", [], $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.exam.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function examGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Exam service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ExamServiceException('Exam service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $extraHeaders
     */
    private function examPost(string $path, array $data = [], ?string $token = null, array $extraHeaders = []): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }
            if ($extraHeaders !== []) {
                $client = $client->withHeaders($extraHeaders);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Exam service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ExamServiceException('Exam service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $extraHeaders
     */
    private function examPut(string $path, array $data = [], ?string $token = null, array $extraHeaders = []): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }
            if ($extraHeaders !== []) {
                $client = $client->withHeaders($extraHeaders);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Exam service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ExamServiceException('Exam service is unavailable.');
        }
    }

    private function examDelete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
        } catch (ConnectionException $e) {
            Log::error('Exam service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new ExamServiceException('Exam service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.exam.internal_service_key', '');

        if ($key === '') {
            throw new ExamServiceException('Exam internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        $serviceName = (string) config('services.exam.service_name', 'exam-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'exam');

        if ($baseUrl === null || $baseUrl === '') {
            throw new ExamServiceException('Exam service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        $this->logExamCall($response);

        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 409, 422, 429], true)) {
            Log::error('Exam API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new ExamServiceException('Exam service is unavailable.');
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
            throw new ExamServiceException('Auth token missing.');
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

    private function logExamCall(Response $response): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $path = parse_url((string) $response->effectiveUri(), PHP_URL_PATH) ?: 'unknown';
        error_log(sprintf('[exam-client] %s -> %d', $path, $response->status()));
    }
}
