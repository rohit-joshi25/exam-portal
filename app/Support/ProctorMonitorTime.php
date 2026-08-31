<?php

namespace App\Support;

use App\Models\ExamAttempt;
use App\Models\ProctorMonitorSession;
use Illuminate\Support\Facades\Auth;

class ProctorMonitorTime
{
    /**
     * Start (or resume) a viewer monitoring session when LiveKit token is issued.
     */
    public static function startForAttempt(ExamAttempt $attempt, string $viewerRole = 'admin'): ProctorMonitorSession
    {
        $adminId = $viewerRole === 'admin' ? Auth::guard('admin')->id() : null;
        $superAdminId = $viewerRole === 'superadmin' ? Auth::guard('superadmin')->id() : null;

        $open = ProctorMonitorSession::query()
            ->whereNull('ended_at')
            ->where('attempt_id', $attempt->id)
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->when($superAdminId, fn ($q) => $q->where('super_admin_id', $superAdminId))
            ->latest('id')
            ->first();

        if ($open) {
            $open->touchHeartbeat();

            return $open;
        }

        return ProctorMonitorSession::query()->create([
            'school_id' => $attempt->school_id,
            'exam_id' => $attempt->exam_id,
            'attempt_id' => $attempt->id,
            'admin_id' => $adminId,
            'super_admin_id' => $superAdminId,
            'viewer_role' => $viewerRole,
            'started_at' => now(),
            'last_heartbeat_at' => now(),
            'duration_seconds' => 0,
        ]);
    }

    public static function heartbeat(int $sessionId, string $viewerRole = 'admin'): ?ProctorMonitorSession
    {
        $session = ProctorMonitorSession::query()->whereKey($sessionId)->whereNull('ended_at')->first();
        if (! $session) {
            return null;
        }

        if ($viewerRole === 'admin' && (int) $session->admin_id !== (int) Auth::guard('admin')->id()) {
            return null;
        }
        if ($viewerRole === 'superadmin' && (int) $session->super_admin_id !== (int) Auth::guard('superadmin')->id()) {
            return null;
        }

        // Close stale open sessions for this viewer older than 3 minutes without heartbeat.
        ProctorMonitorSession::query()
            ->whereNull('ended_at')
            ->where('last_heartbeat_at', '<', now()->subMinutes(3))
            ->when($viewerRole === 'admin', fn ($q) => $q->where('admin_id', Auth::guard('admin')->id()))
            ->when($viewerRole === 'superadmin', fn ($q) => $q->where('super_admin_id', Auth::guard('superadmin')->id()))
            ->where('id', '!=', $session->id)
            ->get()
            ->each->end();

        $session->touchHeartbeat();

        return $session;
    }

    public static function end(int $sessionId, string $viewerRole = 'admin'): void
    {
        $session = ProctorMonitorSession::query()->whereKey($sessionId)->whereNull('ended_at')->first();
        if (! $session) {
            return;
        }

        if ($viewerRole === 'admin' && (int) $session->admin_id !== (int) Auth::guard('admin')->id()) {
            return;
        }
        if ($viewerRole === 'superadmin' && (int) $session->super_admin_id !== (int) Auth::guard('superadmin')->id()) {
            return;
        }

        $session->end();
    }
}
