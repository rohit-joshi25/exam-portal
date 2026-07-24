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
            fn (string $accessToken): Response => $this->get('/api/v1/questions', $query, $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function questionsMeta(?string $token, ?string $refreshToken): array
    {
        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get('/api/v1/questions/meta', [], $accessToken)
        );
    }

    /**
     * @return array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}
     */
    public function showQuestion(?string $token, ?string $refreshToken, int $questionId, bool $includePassage = false): array
    {
        $query = $includePassage ? ['include_passage' => 1] : [];

        return $this->jsonResultWithTokenRefresh(
            $token,
            $refreshToken,
            fn (string $accessToken): Response => $this->get("/api/v1/questions/{$questionId}", $query, $accessToken)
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
            fn (string $accessToken): Response => $this->post('/api/v1/questions', $data, $accessToken)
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
            fn (string $accessToken): Response => $this->put("/api/v1/questions/{$questionId}", $data, $accessToken)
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
            fn (string $accessToken): Response => $this->delete("/api/v1/questions/{$questionId}", $accessToken)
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
                            $file->getClientOriginalName() ?: 'questions.csv',
                        )
                        ->post("{$this->baseUrl()}/api/v1/questions/import");
                } catch (ConnectionException $e) {
                    Log::error('Question bank unreachable', ['path' => '/api/v1/questions/import', 'message' => $e->getMessage()]);
                    throw new QuestionBankServiceException('Question bank service is unavailable.');
                }
            }
        );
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
            fn (string $accessToken): Response => $this->get('/api/v1/passages', $query, $accessToken)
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
            fn (string $accessToken): Response => $this->get("/api/v1/passages/{$passageId}", [], $accessToken)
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
            fn (string $accessToken): Response => $this->post('/api/v1/passages', $data, $accessToken)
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
            fn (string $accessToken): Response => $this->put("/api/v1/passages/{$passageId}", $data, $accessToken)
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
            fn (string $accessToken): Response => $this->delete("/api/v1/passages/{$passageId}", $accessToken)
        );
    }

    /**
     * @param  list<int>  $ids
     * @return array{status:int,body:array<string,mixed>}
     */
    public function questionsByIds(array $ids, ?int $schoolId = null, bool $stripAnswers = false): array
    {
        $payload = [
            'ids' => array_values($ids),
            'strip_answers' => $stripAnswers,
        ];
        if ($schoolId !== null) {
            $payload['school_id'] = $schoolId;
        }

        return $this->jsonResult($this->postInternal('/api/v1/internal/questions/by-ids', $payload));
    }

    /**
     * @param  list<int>  $ids
     * @return array{status:int,body:array<string,mixed>}
     */
    public function validateQuestionIds(array $ids, int $schoolId, ?string $class = null, ?string $subject = null): array
    {
        $payload = [
            'ids' => array_values($ids),
            'school_id' => $schoolId,
        ];
        if ($class !== null) {
            $payload['class'] = $class;
        }
        if ($subject !== null) {
            $payload['subject'] = $subject;
        }

        return $this->jsonResult($this->postInternal('/api/v1/internal/questions/validate', $payload));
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
    private function get(string $path, array $query = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->get("{$this->baseUrl()}{$path}", $query);
        } catch (ConnectionException $e) {
            Log::error('Question bank unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->post("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Question bank unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function postInternal(string $path, array $data = []): Response
    {
        return $this->post($path, $data, null);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function put(string $path, array $data = [], ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->put("{$this->baseUrl()}{$path}", $data);
        } catch (ConnectionException $e) {
            Log::error('Question bank unreachable', ['path' => $path, 'message' => $e->getMessage()]);
            throw new QuestionBankServiceException('Question bank service is unavailable.');
        }
    }

    private function delete(string $path, ?string $token = null): Response
    {
        try {
            $client = $this->request();
            if ($token !== null && $token !== '') {
                $client = $client->withToken($token);
            }

            return $client->delete("{$this->baseUrl()}{$path}");
        } catch (ConnectionException $e) {
            Log::error('Question bank unreachable', ['path' => $path, 'message' => $e->getMessage()]);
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
        if (! $response->successful() && ! in_array($response->status(), [400, 401, 403, 404, 422, 429], true)) {
            Log::error('Question bank API error', ['status' => $response->status(), 'body' => $response->body()]);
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

        $result = $this->jsonResult($callback($token));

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
