<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\SettingsServiceException;
use App\Services\Settings\SettingsServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait InteractsWithSettingsService
{
    /**
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @param  list<int>  $okStatuses
     */
    protected function trySettingsMutation(
        Request $request,
        string $guard,
        callable $call,
        array $okStatuses,
        ?string $successMessage = null,
        bool $backOnSuccess = true,
        ?string $successRoute = null,
    ): RedirectResponse {
        $client = app(SettingsServiceClient::class);
        if (! $client->isEnabled()) {
            throw ValidationException::withMessages([
                'app_name' => ['Settings service is disabled.'],
            ]);
        }

        [$token, $refresh] = $this->settingsServiceTokens($request, $guard);
        if ($token === '') {
            throw ValidationException::withMessages([
                'app_name' => ['Settings session token missing. Please log in again.'],
            ]);
        }

        try {
            $result = $call($token, $refresh);
        } catch (SettingsServiceException $e) {
            throw ValidationException::withMessages([
                'app_name' => [$e->getMessage()],
            ]);
        }

        $this->syncSettingsServiceTokens($request, $result, $guard);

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
                'app_name' => [(string) ($body['message'] ?? 'Unable to complete settings-service request.')],
            ]);
        }

        throw ValidationException::withMessages([
            'app_name' => ['Settings service is unavailable (HTTP '.$status.').'],
        ]);
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function settingsServiceTokens(Request $request, string $guard): array
    {
        if ($guard === 'admin') {
            return [
                (string) $request->session()->get('admin_auth_token', ''),
                (string) $request->session()->get('admin_refresh_token', ''),
            ];
        }

        return [
            (string) $request->session()->get('superadmin_auth_token', ''),
            (string) $request->session()->get('superadmin_refresh_token', ''),
        ];
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    protected function syncSettingsServiceTokens(Request $request, array $result, string $guard): void
    {
        $access = $guard === 'admin' ? 'admin_auth_token' : 'superadmin_auth_token';
        $refresh = $guard === 'admin' ? 'admin_refresh_token' : 'superadmin_refresh_token';

        if (! empty($result['refreshed_token'])) {
            $request->session()->put($access, $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put($refresh, $result['refreshed_refresh_token']);
        }
    }
}
