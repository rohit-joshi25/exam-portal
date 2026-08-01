<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\ReportingServiceException;
use App\Services\Reporting\ReportingServiceClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

trait InteractsWithReportingService
{
    protected function reportingClient(): ReportingServiceClient
    {
        return app(ReportingServiceClient::class);
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function reportingTokens(Request $request, string $guard): array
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
    protected function syncReportingTokens(Request $request, array $result, string $guard): void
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
     * @param  callable(string,string):array{status:int,body:array<string,mixed>,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     * @return array<string, mixed>
     */
    protected function callReportingJson(Request $request, string $guard, callable $call): array
    {
        $client = $this->reportingClient();
        if (! $client->isEnabled()) {
            abort(503, 'Reporting service is disabled.');
        }

        [$token, $refresh] = $this->reportingTokens($request, $guard);
        if ($token === '') {
            abort(503, 'Reporting session token missing. Please log in again.');
        }

        try {
            $result = $call($token, $refresh);
        } catch (ReportingServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncReportingTokens($request, $result, $guard);

        if (($result['status'] ?? 0) !== 200 || ! ($result['body']['success'] ?? false)) {
            abort(503, 'Reporting service is unavailable.');
        }

        return $result['body'];
    }

    /**
     * @param  callable(string,string):array{status:int,body:string,refreshed_token?:string,refreshed_refresh_token?:string}  $call
     */
    protected function streamReportingExport(Request $request, string $guard, callable $call, string $fileName)
    {
        $client = $this->reportingClient();
        if (! $client->isEnabled()) {
            abort(503, 'Reporting service is disabled.');
        }

        [$token, $refresh] = $this->reportingTokens($request, $guard);
        if ($token === '') {
            abort(503, 'Reporting session token missing. Please log in again.');
        }

        try {
            $result = $call($token, $refresh);
        } catch (ReportingServiceException $e) {
            abort(503, $e->getMessage());
        }

        $this->syncReportingTokens($request, $result, $guard);

        if (($result['status'] ?? 0) !== 200) {
            abort(503, 'Reporting service is unavailable.');
        }

        return response($result['body'], 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * @param  list<array<string,mixed>>  $items
     * @param  array{current_page?:int,per_page?:int,total?:int}  $meta
     */
    protected function reportingPaginator(Request $request, array $items, array $meta): LengthAwarePaginator
    {
        $page = (int) ($meta['current_page'] ?? 1);
        $perPage = (int) ($meta['per_page'] ?? 50);
        $total = (int) ($meta['total'] ?? count($items));

        return new LengthAwarePaginator(
            $this->reportingObjects($items),
            $total,
            max(1, $perPage),
            max(1, $page),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * @param  list<array<string,mixed>>|array<string,mixed>  $rows
     */
    protected function reportingObjects(array $rows): Collection
    {
        return collect($rows)->map(function ($row) {
            $object = json_decode(json_encode($row));
            if (isset($object->created_at) && is_string($object->created_at)) {
                $object->created_at = Carbon::parse($object->created_at);
            }
            if (isset($object->updated_at) && is_string($object->updated_at)) {
                $object->updated_at = Carbon::parse($object->updated_at);
            }
            if (isset($object->occurred_at) && is_string($object->occurred_at)) {
                $object->occurred_at = Carbon::parse($object->occurred_at);
            }
            if (isset($object->submitted_at) && is_string($object->submitted_at)) {
                $object->submitted_at = Carbon::parse($object->submitted_at);
            }
            if (isset($object->schedule->start_at) && is_string($object->schedule->start_at)) {
                $object->schedule->start_at = Carbon::parse($object->schedule->start_at);
            }
            if (isset($object->schedule->end_at) && is_string($object->schedule->end_at)) {
                $object->schedule->end_at = Carbon::parse($object->schedule->end_at);
            }

            return $object;
        });
    }
}
