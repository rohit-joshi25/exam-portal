<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSecurityLogController extends Controller
{
    public function index()
    {
        $admin = auth('admin')->user();
        abort_unless($admin, 403);

        $schoolAdminIds = Admin::query()
            ->where('school_id', $admin->school_id)
            ->pluck('id');

        $logs = SecurityLog::query()
            ->where('guard', 'admin')
            ->whereIn('user_id', $schoolAdminIds)
            ->where(function ($q) {
                $q->where('event', 'like', '%login%')
                    ->orWhere('event', 'like', '%logout%')
                    ->orWhere('event', 'like', '%otp%');
            })
            ->latest()
            ->paginate(50);

        foreach ($logs as $log) {
            $agent = new Agent();
            $agent->setUserAgent((string) $log->user_agent);

            $log->browser = $agent->browser();
            $log->browser_version = $agent->version($log->browser);
            $log->platform = $agent->platform();

            if ($log->ip_address !== '127.0.0.1') {
                $position = Location::get($log->ip_address);
                $log->location = $position
                    ? trim(($position->cityName ?? '').', '.($position->countryName ?? ''), ', ')
                    : 'Unknown';
            } else {
                $log->location = 'Localhost';
            }
        }

        return view('admin.security.logs', compact('logs'));
    }

    public function download()
    {
        view('');
    }


    public function export()
    {
        $admin = auth('admin')->user();
        abort_unless($admin, 403);

        $fileName = 'admin_login_history_' . now()->format('Ymd_His') . '.csv';

        return new StreamedResponse(function () use ($admin) {

            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Time',
                'Guard',
                'User ID',
                'Event',
                'IP',
                'User Agent',
                'Description',
                'Payload'
            ]);

            SecurityLog::where('guard', 'admin')
                ->whereIn('user_id', Admin::query()->where('school_id', $admin->school_id)->pluck('id'))
                ->where(function ($q) {
                    $q->where('event', 'like', '%login%')
                        ->orWhere('event', 'like', '%logout%')
                        ->orWhere('event', 'like', '%otp%');
                })
                ->latest()
                ->chunk(500, function ($logs) use ($handle) {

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
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ]);
    }

    public function studentIndex()
    {
        $admin = auth('admin')->user();

        // Join with users table to filter by institution and get student names
        $logs = SecurityLog::whereIn('guard', ['web', 'student'])
            ->join('users', 'security_logs.user_id', '=', 'users.id')
            ->where('users.school_id', $admin->school_id)
            ->select('security_logs.*', 'users.name as student_name', 'users.email as student_email')
            ->latest('security_logs.created_at')
            ->paginate(50);

        return view('admin.security.student_logs', compact('logs'));
    }

    public function studentExport()
    {
        $fileName = 'student_activity_logs_' . now()->format('Ymd_His') . '.csv';
        $admin = auth('admin')->user();

        return new StreamedResponse(function () use ($admin) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Time', 'Student Name', 'Email', 'Event', 'IP', 'Description']);

            SecurityLog::whereIn('guard', ['web', 'student'])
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
                            $log->event,
                            $log->ip_address,
                            $log->description,
                        ]);
                    }
                });

            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ]);
    }
}
