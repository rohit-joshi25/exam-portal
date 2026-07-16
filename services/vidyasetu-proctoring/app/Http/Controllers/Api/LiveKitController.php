<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\LiveKit\LiveKitTokenService;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveKitController extends Controller
{
    public function __construct(
        private readonly LiveKitTokenService $livekit,
    ) {}

    public function config(): JsonResponse
    {
        return response()->json($this->livekit->clientConfig());
    }

    public function studentToken(Request $request, int $attemptId): JsonResponse
    {
        if (! $this->livekit->isEnabled()) {
            return response()->json(['enabled' => false], 404);
        }

        /** @var User $student */
        $student = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereKey($attemptId)
            ->first();

        if ($attempt === null) {
            return response()->json(['error' => 'Attempt not found.'], 404);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json(['error' => 'Exam not in progress.'], 422);
        }

        return response()->json($this->tokenPayload(
            'student-'.$student->id,
            (int) $attempt->id,
            publisher: true,
        ));
    }

    public function viewerToken(Request $request, int $attemptId): JsonResponse
    {
        if (! $this->livekit->isEnabled()) {
            return response()->json(['enabled' => false], 404);
        }

        $attempt = $this->resolveAccessibleAttempt($request, $attemptId);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $viewer */
        $viewer = $request->attributes->get('auth_user');
        $prefix = $actor === 'superadmin' ? 'superadmin' : 'admin';

        return response()->json($this->tokenPayload(
            $prefix.'-'.$viewer->id.'-'.uniqid('', true),
            (int) $attempt->id,
            publisher: false,
        ));
    }

    /**
     * @return array{enabled:bool,url:?string,token:string,room:string}
     */
    private function tokenPayload(string $identity, int $attemptId, bool $publisher): array
    {
        return [
            'enabled' => true,
            'url' => $this->livekit->url(),
            'token' => $publisher
                ? $this->livekit->createPublisherToken($identity, $attemptId)
                : $this->livekit->createSubscriberToken($identity, $attemptId),
            'room' => $this->livekit->roomNameForAttempt($attemptId),
        ];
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
}
