<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\AdminServiceException;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\School;
use App\Models\SuperAdmin;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

trait InteractsWithAdminService
{
    /**
     * Call admin-service for a Blade mutation. Never falls back to local DB.
     *
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @param  list<int>  $okStatuses
     */
    protected function callAdminServiceMutation(
        Request $request,
        string $guard,
        callable $call,
        array $okStatuses,
        ?string $successRoute = null,
        ?string $successMessage = null,
        bool $backOnSuccess = false,
    ): RedirectResponse {
        $client = app(AdminServiceClient::class);
        if (! $client->isEnabled()) {
            throw ValidationException::withMessages([
                'email' => ['Admin service is disabled.'],
            ]);
        }

        [$token, $refresh] = $this->adminServiceTokens($request, $guard);
        if ($token === '') {
            throw ValidationException::withMessages([
                'email' => ['Admin session token missing. Please log in again.'],
            ]);
        }

        try {
            $result = $call($token, $refresh);
        } catch (AdminServiceException $e) {
            throw ValidationException::withMessages([
                'email' => [$e->getMessage()],
            ]);
        }

        $this->syncAdminServiceTokens($request, $result, $guard);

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
                'email' => [(string) ($body['message'] ?? 'Unable to complete admin-service request.')],
            ]);
        }

        throw ValidationException::withMessages([
            'email' => ['Admin service is unavailable (HTTP '.$status.').'],
        ]);
    }

    /**
     * @deprecated Use callAdminServiceMutation — kept name as alias during transition.
     *
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @param  list<int>  $okStatuses
     */
    protected function tryAdminServiceMutation(
        Request $request,
        string $guard,
        callable $call,
        array $okStatuses,
        ?string $successRoute = null,
        ?string $successMessage = null,
        bool $backOnSuccess = false,
    ): RedirectResponse {
        return $this->callAdminServiceMutation(
            $request,
            $guard,
            $call,
            $okStatuses,
            $successRoute,
            $successMessage,
            $backOnSuccess,
        );
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function adminServiceTokens(Request $request, string $guard): array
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
    protected function syncAdminServiceTokens(Request $request, array $result, string $guard): void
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

    /**
     * @param  array<string, mixed>  $body
     */
    protected function hydrateAdminPaginator(Request $request, array $body, int $defaultPerPage = 15): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(fn (array $row): Admin => $this->hydrateAdminModel($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? $defaultPerPage),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function hydrateAdminRequestPaginator(Request $request, array $body, int $defaultPerPage = 15): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];

        $items = collect($rows)->map(function (array $row): AdminRequest {
            $school = null;
            $requester = null;
            $target = null;

            if (isset($row['school']) && is_array($row['school'])) {
                $school = (new School)->newFromBuilder($row['school']);
                unset($row['school']);
            }
            if (isset($row['requester']) && is_array($row['requester'])) {
                $requester = (new Admin)->newFromBuilder($row['requester']);
                unset($row['requester']);
            }
            if (isset($row['target_user']) && is_array($row['target_user'])) {
                $target = (new Admin)->newFromBuilder($row['target_user']);
                unset($row['target_user']);
            } elseif (isset($row['targetUser']) && is_array($row['targetUser'])) {
                $target = (new Admin)->newFromBuilder($row['targetUser']);
                unset($row['targetUser']);
            }

            $model = (new AdminRequest)->newFromBuilder($row);
            if ($school) {
                $model->setRelation('school', $school);
            }
            if ($requester) {
                $model->setRelation('requester', $requester);
            }
            if ($target) {
                $model->setRelation('targetUser', $target);
            }

            return $model;
        });

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? $defaultPerPage),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $body
     * @return Collection<int, SuperAdmin>
     */
    protected function hydrateSubSuperAdmins(array $body): Collection
    {
        $rows = $body['data'] ?? [];

        return collect($rows)->map(fn (array $row): SuperAdmin => (new SuperAdmin)->newFromBuilder($row));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function hydrateAdminModel(array $row): Admin
    {
        $school = null;
        if (isset($row['school']) && is_array($row['school'])) {
            $school = (new School)->newFromBuilder($row['school']);
            unset($row['school']);
        }

        $admin = (new Admin)->newFromBuilder($row);
        if ($school) {
            $admin->setRelation('school', $school);
        }

        return $admin;
    }

    protected function emptyAdminPaginator(Request $request, int $perPage = 15): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, $perPage, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }
}
