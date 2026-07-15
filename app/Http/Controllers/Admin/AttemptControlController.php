<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExamServiceException;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Services\Exam\ExamServiceClient;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\Request;

class AttemptControlController extends Controller
{
    public function __construct(
        private readonly ExamServiceClient $exams,
    ) {}

    public function terminate(Request $request, $attemptId)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::where('school_id', $admin->school_id)->findOrFail($attemptId);
        abort_unless(ExamMonitorAccess::canAdminAccessAttempt($admin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->exams->adminTerminateAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $attemptId,
                ['reason' => $request->input('reason', 'Manual Action')],
            );
        } catch (ExamServiceException $e) {
            return $this->fallbackTerminate($request, $attempt);
        }

        $this->syncTokens($request, $result);

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            return response()->json(['status' => 'terminated']);
        }

        return response()->json([
            'error' => $result['body']['message'] ?? 'Exam not in progress',
        ], ($result['status'] ?? 400) === 200 ? 400 : (int) ($result['status'] ?? 400));
    }

    public function extendTime(Request $request, $attemptId)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::where('school_id', $admin->school_id)->findOrFail($attemptId);
        abort_unless(ExamMonitorAccess::canAdminAccessAttempt($admin, $attempt), 403, 'You are not assigned to this student.');

        $minutes = (int) $request->input('minutes', 5);

        try {
            $result = $this->exams->adminExtendAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $attemptId,
                ['minutes' => $minutes],
            );
        } catch (ExamServiceException $e) {
            $seconds = $minutes * 60;
            $attempt->increment('extra_time_seconds', $seconds);

            return response()->json(['status' => 'extended', 'added_seconds' => $seconds]);
        }

        $this->syncTokens($request, $result);

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            return response()->json([
                'status' => 'extended',
                'added_seconds' => $result['body']['added_seconds'] ?? ($minutes * 60),
            ]);
        }

        return response()->json([
            'error' => $result['body']['message'] ?? 'Unable to extend time',
        ], (int) ($result['status'] ?? 400));
    }

    public function forceSubmit(Request $request, $attemptId)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::where('school_id', $admin->school_id)->findOrFail($attemptId);
        abort_unless(ExamMonitorAccess::canAdminAccessAttempt($admin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->exams->adminForceSubmitAttempt(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $attemptId,
                ['reason' => $request->input('reason', 'Force submitted by Admin')],
            );
        } catch (ExamServiceException $e) {
            return response()->json(['error' => 'Exam service unavailable.'], 503);
        }

        $this->syncTokens($request, $result);

        if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
            return response()->json(['status' => 'evaluated']);
        }

        return response()->json([
            'error' => $result['body']['message'] ?? 'Unable to force submit',
        ], (int) ($result['status'] ?? 400));
    }

    private function fallbackTerminate(Request $request, ExamAttempt $attempt)
    {
        if ($attempt->status !== 'in_progress') {
            return response()->json(['error' => 'Exam not in progress'], 400);
        }

        $attempt->update([
            'status' => 'terminated',
            'terminated_reason' => 'Terminated by Admin: '.($request->reason ?? 'Manual Action'),
            'submitted_at' => now(),
        ]);

        return response()->json(['status' => 'terminated']);
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
