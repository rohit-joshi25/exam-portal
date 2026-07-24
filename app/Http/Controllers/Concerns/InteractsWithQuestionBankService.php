<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\QuestionBankServiceException;
use App\Services\QuestionBank\QuestionBankServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

trait InteractsWithQuestionBankService
{
    /**
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @param  list<int>  $okStatuses
     */
    protected function tryQuestionBankMutation(
        Request $request,
        callable $call,
        array $okStatuses,
        ?string $successRoute = null,
        ?string $successMessage = null,
        bool $backOnSuccess = false,
    ): ?RedirectResponse {
        $client = app(QuestionBankServiceClient::class);
        if (! $client->isEnabled()) {
            return null;
        }

        $token = (string) $request->session()->get('admin_auth_token', '');
        $refresh = (string) $request->session()->get('admin_refresh_token', '');
        if ($token === '') {
            return null;
        }

        try {
            $result = $call($token, $refresh);
        } catch (QuestionBankServiceException $e) {
            Log::warning('Question bank call failed; using local fallback', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        $this->syncQuestionBankTokens($request, $result);

        $status = (int) ($result['status'] ?? 0);
        $body = $result['body'] ?? [];

        if (in_array($status, $okStatuses, true) && ($body['success'] ?? false)) {
            $message = $successMessage ?? (string) ($body['message'] ?? 'Saved successfully.');
            if ($backOnSuccess) {
                return back()->with('success', $message);
            }
            if ($successRoute !== null) {
                return redirect()->route($successRoute)->with('success', $message);
            }

            return back()->with('success', $message);
        }

        if ($status >= 400 && $status < 500) {
            if ($status === 422 && is_array($body['errors'] ?? null)) {
                throw ValidationException::withMessages($body['errors']);
            }

            throw ValidationException::withMessages([
                'question_text' => [(string) ($body['message'] ?? 'Unable to complete question-bank request.')],
            ]);
        }

        Log::warning('Question bank unexpected status; using local fallback', [
            'status' => $status,
            'body' => $body,
        ]);

        return null;
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    protected function syncQuestionBankTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
