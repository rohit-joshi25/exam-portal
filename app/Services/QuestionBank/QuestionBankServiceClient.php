<?php

namespace App\Services\QuestionBank;

use App\Exceptions\QuestionBankServiceException;
use App\Services\Auth\ConsulService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuestionBankServiceClient
{
    public function __construct(
        private readonly ConsulService $consul,
    ) {}

    public function isEnabled(): bool
    {
        return filter_var(config('services.question_bank.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listQuestions(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbGet('/api/v1/questions', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function meta(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbGet('/api/v1/questions/meta', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createClass(?string $token, ?string $refreshToken, array $payload): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPost('/api/v1/catalog/classes', $payload, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createSubject(?string $token, ?string $refreshToken, array $payload): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPost('/api/v1/catalog/subjects', $payload, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showQuestion(?string $token, ?string $refreshToken, int $questionId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbGet("/api/v1/questions/{$questionId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createQuestion(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPost('/api/v1/questions', $data, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updateQuestion(?string $token, ?string $refreshToken, int $questionId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPut("/api/v1/questions/{$questionId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function deleteQuestion(?string $token, ?string $refreshToken, int $questionId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbDelete("/api/v1/questions/{$questionId}", $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function importQuestions(?string $token, ?string $refreshToken, UploadedFile $file): array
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
                        ->post("{$this->baseUrl()}/api/v1/questions/import");
                } catch (ConnectionException $e) {
                    Log::error('Question-bank service unreachable', ['path' => '/api/v1/questions/import', 'message' => $e->getMessage()]);
                    throw new QuestionBankServiceException('Question bank service is unavailable.');
                }
            }
        );
    }

    /**
     * @return array{status:int,body:string,headers:array<string,array<int,string>|string>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function importSample(?string $token, ?string $refreshToken): array
    {
        if ($token === null || $token === '') {
            throw new QuestionBankServiceException('Auth token missing.');
        }

        $response = $this->qbGet('/api/v1/questions/import/sample', [], $token);
        $result = [
            'status' => $response->status(),
            'body' => $response->body(),
            'headers' => $response->headers(),
        ];

        if ($response->status() !== 401 || $refreshToken === null || $refreshToken === '') {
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

        $retry = $this->qbGet('/api/v1/questions/import/sample', [], $newAccessToken);
        $result = [
            'status' => $retry->status(),
            'body' => $retry->body(),
            'headers' => $retry->headers(),
            'refreshed_token' => $newAccessToken,
            'refreshed_refresh_token' => (string) ($refresh['body']['refresh_token'] ?? ''),
        ];

        return $result;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function listPassages(?string $token, ?string $refreshToken, array $query = []): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbGet('/api/v1/passages', $query, $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function createPassage(?string $token, ?string $refreshToken, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPost('/api/v1/passages', $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showPassage(?string $token, ?string $refreshToken, int $passageId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbGet("/api/v1/passages/{$passageId}", [], $accessToken)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function updatePassage(?string $token, ?string $refreshToken, int $passageId, array $data): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbPut("/api/v1/passages/{$passageId}", $data, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function deletePassage(?string $token, ?string $refreshToken, int $passageId): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->qbDelete("/api/v1/passages/{$passageId}", $accessToken)
        );
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.question_bank.timeout', 15))
            ->acceptJson()
            ->withHeaders($this->internalHeaders());
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function qbGet(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Question-bank service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function qbPost(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Question-bank service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function qbPut(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Question-bank service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    private function qbDelete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
        } catch (ConnectionException $e) {
            Log::error('Question-bank service unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function internalHeaders(): array
    {
        $key = (string) config('services.question_bank.internal_service_key', '');

        if ($key === '') {
            throw new QuestionBankServiceException('Question bank internal key is not configured.');
        }

        return ['X-OEMS-Internal-Key' => $key];
    }

    private function baseUrl(): string
    {
        if (filter_var(config('services.question_bank.prefer_fallback', true), FILTER_VALIDATE_BOOLEAN)) {
            $fallback = rtrim((string) config('services.question_bank.fallback_url', ''), '/');
            if ($fallback !== '') {
                return $fallback;
            }
        }

        $serviceName = (string) config('services.question_bank.service_name', 'question-bank-service');
        $baseUrl = $this->consul->resolveServiceBaseUrl($serviceName, 'question_bank');

        if ($baseUrl === null || $baseUrl === '') {
            throw new QuestionBankServiceException('Question bank service could not be discovered.');
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @return array{status:int,body:array<string,mixed>}
     */
    private function jsonResult(Response $response): array
    {
        if (! $response->successful() && ! in_array($response->status(), [401, 403, 404, 422, 429], true)) {
            Log::error('Question-bank API error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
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
            throw new QuestionBankServiceException('Auth token missing.');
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
