<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SecurityLog;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 50)));

        $logs = SecurityLog::query()
            ->when($request->filled('guard'), fn ($q) => $q->where('guard', $request->string('guard')->toString()))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')->toString()))
            ->latest()
            ->paginate($perPage);

        $items = collect($logs->items());
        $this->hydrateActorDetails($items);

        return response()->json([
            'success' => true,
            'logs' => $items->values()->map(fn (SecurityLog $log) => $this->serializeLog($log))->all(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        $perPage = min(100, max(1, (int) $request->integer('per_page', 50)));

        $logs = SecurityLog::query()
            ->where('guard', 'admin')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'logs' => collect($logs->items())->map(fn (SecurityLog $log) => $this->serializeLog($log))->all(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function studentIndex(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        $perPage = min(100, max(1, (int) $request->integer('per_page', 50)));

        $logs = SecurityLog::query()
            ->whereIn('guard', ['web', 'student'])
            ->join('users', 'security_logs.user_id', '=', 'users.id')
            ->where('users.school_id', $admin->school_id)
            ->select('security_logs.*', 'users.name as student_name', 'users.email as student_email')
            ->latest('security_logs.created_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'logs' => collect($logs->items())->map(function ($log) {
                return [
                    'id' => $log->id,
                    'guard' => $log->guard,
                    'user_id' => $log->user_id,
                    'event' => $log->event,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'description' => $log->description,
                    'payload' => $log->payload,
                    'student_name' => $log->student_name ?? null,
                    'student_email' => $log->student_email ?? null,
                    'created_at' => optional($log->created_at)?->toIso8601String(),
                ];
            })->all(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function studentExport(Request $request): StreamedResponse|JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin || ! $admin->school_id) {
            return response()->json(['success' => false, 'message' => 'School context required.'], 403);
        }

        $fileName = 'student_security_logs_'.now()->format('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($admin) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Time', 'Student', 'Email', 'Guard', 'User ID', 'Event', 'IP', 'User Agent', 'Description']);

            SecurityLog::query()
                ->whereIn('guard', ['web', 'student'])
                ->join('users', 'security_logs.user_id', '=', 'users.id')
                ->where('users.school_id', $admin->school_id)
                ->select('security_logs.*', 'users.name as student_name', 'users.email as student_email')
                ->latest('security_logs.created_at')
                ->chunk(500, function ($logs) use ($handle) {
                    foreach ($logs as $log) {
                        fputcsv($handle, [
                            $log->created_at,
                            $log->student_name,
                            $log->student_email,
                            $log->guard,
                            $log->user_id,
                            $log->event,
                            $log->ip_address,
                            $log->user_agent,
                            $log->description,
                        ]);
                    }
                });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'guard' => ['required', 'string', 'max:50'],
            'user_id' => ['nullable', 'integer'],
            'event' => ['required', 'string', 'max:100'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:255'],
            'payload' => ['nullable', 'array'],
        ]);

        $log = SecurityLog::query()->create($validated);

        return response()->json([
            'success' => true,
            'log' => $this->serializeLog($log),
        ], 201);
    }

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $guardFilter = $request->string('guard')->toString();
        $fileName = 'platform_activity_logs_'.now()->format('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($guardFilter) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Time', 'Guard', 'Role', 'Name', 'Email', 'User ID', 'Event', 'IP', 'Description', 'Route', 'Method', 'Payload',
            ]);

            SecurityLog::query()
                ->when($guardFilter !== '', fn ($q) => $q->where('guard', $guardFilter))
                ->latest()
                ->chunk(500, function ($logs) use ($handle) {
                    $this->hydrateActorDetails($logs);
                    foreach ($logs as $log) {
                        fputcsv($handle, [
                            $log->created_at,
                            $log->guard,
                            $log->actor_role ?? null,
                            $log->actor_name ?? null,
                            $log->actor_email ?? null,
                            $log->user_id,
                            $log->event,
                            $log->ip_address,
                            $log->description,
                            data_get($log->payload, 'route_name'),
                            data_get($log->payload, 'method'),
                            $log->payload ? json_encode($log->payload) : null,
                        ]);
                    }
                });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function adminExport(Request $request): StreamedResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        $fileName = 'admin_security_logs_'.now()->format('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($admin) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Time', 'Guard', 'User ID', 'Event', 'IP', 'User Agent', 'Description', 'Payload']);

            $query = SecurityLog::query()->where('guard', 'admin')->latest();

            $query->chunk(500, function ($logs) use ($handle) {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->created_at,
                        $log->guard,
                        $log->user_id,
                        $log->event,
                        $log->ip_address,
                        $log->user_agent,
                        $log->description,
                        $log->payload ? json_encode($log->payload) : null,
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLog(SecurityLog $log): array
    {
        return [
            'id' => $log->id,
            'guard' => $log->guard,
            'user_id' => $log->user_id,
            'event' => $log->event,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'description' => $log->description,
            'payload' => $log->payload,
            'actor_name' => $log->actor_name ?? null,
            'actor_email' => $log->actor_email ?? null,
            'actor_role' => $log->actor_role ?? null,
            'created_at' => optional($log->created_at)?->toIso8601String(),
        ];
    }

    private function hydrateActorDetails(iterable $logs): void
    {
        $groupedIds = [
            'superadmin' => [],
            'admin' => [],
            'student' => [],
            'web' => [],
        ];

        foreach ($logs as $log) {
            if ($log->user_id && array_key_exists($log->guard, $groupedIds)) {
                $groupedIds[$log->guard][] = $log->user_id;
            }
        }

        $superAdmins = SuperAdmin::query()->whereIn('id', array_unique($groupedIds['superadmin']))->get()->keyBy('id');
        $admins = Admin::query()->whereIn('id', array_unique($groupedIds['admin']))->get()->keyBy('id');
        $students = User::query()
            ->whereIn('id', array_unique(array_merge($groupedIds['student'], $groupedIds['web'])))
            ->get()
            ->keyBy('id');

        foreach ($logs as $log) {
            $actor = match ($log->guard) {
                'superadmin' => $superAdmins->get($log->user_id),
                'admin' => $admins->get($log->user_id),
                'student', 'web' => $students->get($log->user_id),
                default => null,
            };

            $log->actor_name = $actor?->name ?? 'Unknown';
            $log->actor_email = $actor?->email ?? '-';
            $log->actor_role = $actor?->role ?? ($log->guard === 'student' ? 'student' : $log->guard);
        }
    }
}
