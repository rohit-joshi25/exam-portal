<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\ExamStream;
use App\Models\SuperAdmin;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ViewerStreamController extends Controller
{
    public function requestStream(Request $request, int $attemptId): JsonResponse
    {
        $attempt = $this->resolveAccessibleAttempt($request, $attemptId);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $viewer = $request->attributes->get('auth_user');
        $viewerType = $request->attributes->get('auth_actor') === 'superadmin'
            ? SuperAdmin::class
            : Admin::class;

        $stream = ExamStream::query()->create([
            'attempt_id' => $attempt->id,
            'viewer_id' => $viewer->id,
            'viewer_type' => $viewerType,
            'viewer_session_id' => $request->input('session_id'),
            'status' => 'requesting',
        ]);

        return response()->json(['stream_id' => $stream->id]);
    }

    public function viewerSignal(Request $request, int $streamId): JsonResponse
    {
        $stream = $this->resolveOwnedStream($request, $streamId);
        if ($stream instanceof JsonResponse) {
            return $stream;
        }

        $validated = $request->validate([
            'type' => ['required', 'string'],
            'payload' => ['nullable'],
        ]);

        if ($validated['type'] === 'answer') {
            $stream->update(['answer' => $validated['payload']]);

            return response()->json(['status' => 'saved']);
        }

        if ($validated['type'] === 'viewer_ice' && $validated['payload']) {
            $stream->viewer_ice_candidates .= $validated['payload'].'||';
            $stream->save();

            return response()->json(['status' => 'ice_saved']);
        }

        return response()->json(['status' => 'invalid_type'], 400);
    }

    public function pollViewer(Request $request, int $streamId): JsonResponse
    {
        $stream = $this->resolveOwnedStream($request, $streamId);
        if ($stream instanceof JsonResponse) {
            return $stream;
        }

        $offer = $stream->offer;
        $ice = $stream->student_ice_candidates;

        $stream->update(['student_ice_candidates' => null]);

        return response()->json(['offer' => $offer, 'ice_candidates' => $ice]);
    }

    private function resolveAccessibleAttempt(Request $request, int $attemptId): ExamAttempt|JsonResponse
    {
        $attempt = ExamAttempt::query()->find($attemptId);
        if ($attempt === null) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $authUser */
        $authUser = $request->attributes->get('auth_user');

        if ($actor === 'superadmin') {
            if (! ExamMonitorAccess::canSuperAdminAccessAttempt($authUser, $attempt)) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        } else {
            if ((int) $attempt->school_id !== (int) $authUser->school_id) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
            if (! ExamMonitorAccess::canAdminAccessAttempt($authUser, $attempt)) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        }

        return $attempt;
    }

    private function resolveOwnedStream(Request $request, int $streamId): ExamStream|JsonResponse
    {
        $viewer = $request->attributes->get('auth_user');
        $viewerType = $request->attributes->get('auth_actor') === 'superadmin'
            ? SuperAdmin::class
            : Admin::class;

        $stream = ExamStream::query()
            ->where('viewer_id', $viewer->id)
            ->where('viewer_type', $viewerType)
            ->with('attempt')
            ->find($streamId);

        if ($stream === null) {
            return response()->json(['success' => false, 'message' => 'Stream not found.'], 404);
        }

        $attempt = $stream->attempt;
        if ($attempt === null) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $authUser */
        $authUser = $viewer;

        if ($actor === 'superadmin') {
            if (! ExamMonitorAccess::canSuperAdminAccessAttempt($authUser, $attempt)) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        } else {
            if ((int) $attempt->school_id !== (int) $authUser->school_id) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
            if (! ExamMonitorAccess::canAdminAccessAttempt($authUser, $attempt)) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        }

        return $stream;
    }
}
