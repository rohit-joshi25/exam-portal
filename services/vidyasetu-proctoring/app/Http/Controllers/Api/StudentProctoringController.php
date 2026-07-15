<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStream;
use App\Models\ExamViolation;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\ExamViolationLimitService;
use App\Services\ExamViolationSnapshotService;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProctoringController extends Controller
{
    public function __construct(
        private readonly ExamViolationSnapshotService $snapshots,
        private readonly ExamViolationLimitService $violationLimits,
    ) {}

    public function logViolation(Request $request, Exam $exam): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->first();

        if (! $attempt || $attempt->submitted_at) {
            return response()->json(['status' => 'error', 'message' => 'Invalid attempt'], 400);
        }

        if ($request->input('session_token') !== $attempt->session_token) {
            return response()->json([
                'status' => 'error',
                'message' => 'Session conflict: Exam opened in another tab.',
            ], 409);
        }

        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:100'],
            'face_snapshot' => ['nullable', 'string'],
            'screen_snapshot' => ['nullable', 'string'],
        ]);

        $violation = ExamViolation::query()->create([
            'attempt_id' => $attempt->id,
            'user_id' => $student->id,
            'type' => $validated['type'] ?? 'unknown',
            'occurred_at' => now(),
            'ip_address' => $request->ip(),
            'face_snapshot_path' => $this->snapshots->storeDataUrl(
                $request->input('face_snapshot'),
                (int) $attempt->school_id,
                $attempt->id,
                'face'
            ),
            'screen_snapshot_path' => $this->snapshots->storeDataUrl(
                $request->input('screen_snapshot'),
                (int) $attempt->school_id,
                $attempt->id,
                'screen'
            ),
        ]);

        $count = ExamViolation::query()->where('attempt_id', $attempt->id)->count();
        $maxViolations = $this->violationLimits->resolveForExam($exam->loadMissing('school'));

        if ($count > $maxViolations) {
            $attempt->update([
                'status' => 'terminated',
                'submitted_at' => now(),
                'terminated_reason' => 'Violation limit exceeded ('.$count.' violations)',
            ]);

            $this->snapshots->markAttemptSnapshotsExpiry($attempt->fresh());

            return response()->json([
                'status' => 'terminate',
                'message' => 'Violation limit exceeded. Exam will be submitted.',
                'count' => $count,
                'violation_id' => $violation->id,
                'attempt_id' => $attempt->id,
            ]);
        }

        return response()->json([
            'status' => 'recorded',
            'count' => $count,
            'max_violations' => $maxViolations,
            'violation_id' => $violation->id,
            'attempt_id' => $attempt->id,
        ]);
    }

    public function signal(Request $request, int $attemptId): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereKey($attemptId)
            ->firstOrFail();

        $validated = $request->validate([
            'stream_id' => ['required', 'integer'],
            'type' => ['required', 'string'],
            'payload' => ['nullable'],
        ]);

        $stream = ExamStream::query()->findOrFail($validated['stream_id']);

        if ((int) $stream->attempt_id !== (int) $attempt->id) {
            return response()->json(['status' => 'error', 'message' => 'Mismatched attempt'], 403);
        }

        if ($validated['type'] === 'offer' && $validated['payload']) {
            $stream->update([
                'offer' => $validated['payload'],
                'status' => 'offer_sent',
            ]);

            return response()->json(['status' => 'offer_sent']);
        }

        if ($validated['type'] === 'student_ice' && $validated['payload']) {
            $stream->student_ice_candidates .= $validated['payload'].'||';
            $stream->save();

            return response()->json(['status' => 'ice_saved']);
        }

        return response()->json(['status' => 'invalid_request'], 400);
    }

    public function pollSignals(Request $request, int $attemptId): JsonResponse
    {
        /** @var User $student */
        $student = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereKey($attemptId)
            ->firstOrFail();

        $signals = [];

        $newRequests = ExamStream::query()
            ->where('attempt_id', $attempt->id)
            ->where('status', 'requesting')
            ->get();

        foreach ($newRequests as $req) {
            $signals[] = [
                'type' => 'new_viewer',
                'stream_id' => $req->id,
                'session_id' => $req->viewer_session_id,
            ];
        }

        $activeStreams = ExamStream::query()
            ->where('attempt_id', $attempt->id)
            ->whereIn('status', ['offer_sent', 'connected'])
            ->get();

        foreach ($activeStreams as $stream) {
            if ($stream->answer) {
                $signals[] = ['type' => 'answer', 'stream_id' => $stream->id, 'payload' => $stream->answer];
                $stream->update(['answer' => null, 'status' => 'connected']);
            }
            if ($stream->viewer_ice_candidates) {
                $signals[] = ['type' => 'viewer_ice', 'stream_id' => $stream->id, 'payload' => $stream->viewer_ice_candidates];
                $stream->update(['viewer_ice_candidates' => null]);
            }
        }

        return response()->json($signals);
    }
}
