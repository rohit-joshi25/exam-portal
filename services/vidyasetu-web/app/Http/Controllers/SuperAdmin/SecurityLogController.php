<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class SecurityLogController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/security-logs', array_filter([
                'guard' => $request->query('guard'),
                'page' => $request->query('page'),
                'per_page' => 25,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['logs']) ? 'logs' : 'data';

            return view('superadmin.security.logs', [
                'logs' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.security.logs', [
                'logs' => $this->emptyPaginator($request, 25),
            ]);
        }
    }

    public function export(Request $request): Response|RedirectResponse
    {
        try {
            $result = $this->bff($request, 'get', '/api/v1/security-logs/export', query: array_filter([
                'guard' => $request->query('guard'),
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.security.logs')->with('error', $e->getMessage());
        }

        $status = (int) ($result['status'] ?? 500);
        if ($status >= 400) {
            $message = is_array($result['body'] ?? null)
                ? (string) ($result['body']['message'] ?? 'Export failed.')
                : 'Export failed.';

            return redirect()->route('superadmin.security.logs')->with('error', $message);
        }

        $body = $result['body'];
        if (is_array($body)) {
            $rows = $body['data'] ?? $body['logs'] ?? [];
            $csv = $this->toCsv(is_array($rows) ? $rows : []);

            return response($csv, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="security-logs.csv"',
            ]);
        }

        return response((string) $body, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="security-logs.csv"',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['id', 'guard', 'event', 'description', 'ip', 'created_at']);
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            fputcsv($handle, [
                $row['id'] ?? '',
                $row['guard'] ?? '',
                $row['event'] ?? '',
                $row['description'] ?? '',
                $row['ip'] ?? ($row['ip_address'] ?? ''),
                $row['created_at'] ?? '',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }
}
