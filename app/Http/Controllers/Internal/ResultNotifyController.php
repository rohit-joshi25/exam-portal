<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Services\ExamNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultNotifyController extends Controller
{
    public function __invoke(Request $request, int $attemptId): JsonResponse
    {
        $attempt = ExamAttempt::query()
            ->with(['user', 'exam.institution', 'answers'])
            ->find($attemptId);

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found'], 404);
        }

        if ($attempt->approval_status !== 'approved') {
            return response()->json(['success' => false, 'message' => 'Attempt is not approved'], 422);
        }

        app(ExamNotificationService::class)->notifyResultApproved($attempt);

        return response()->json([
            'success' => true,
            'message' => 'Result notification queued',
            'attempt_id' => $attempt->id,
        ]);
    }
}
