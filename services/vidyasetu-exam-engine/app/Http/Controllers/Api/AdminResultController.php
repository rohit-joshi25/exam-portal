<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminResultController extends Controller
{
    public function pending(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));

        $attempts = ExamAttempt::query()
            ->with(['exam:id,title,class,subject,school_id,exam_type', 'user:id,name,email,school_id'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $attempts->items(),
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function approve(Request $request, int $attemptId): JsonResponse
    {
        return $this->setApproval($request, $attemptId, 'approved', 'Result approved successfully.');
    }

    public function reject(Request $request, int $attemptId): JsonResponse
    {
        return $this->setApproval($request, $attemptId, 'rejected', 'Result rejected.');
    }

    private function setApproval(Request $request, int $attemptId, string $status, string $message): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->whereKey($attemptId)
            ->where('school_id', $admin->school_id)
            ->first();

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        if ($attempt->submitted_at === null) {
            return response()->json([
                'success' => false,
                'message' => 'Attempt has not been submitted yet.',
            ], 400);
        }

        $attempt->loadMissing('exam');
        if ($attempt->exam?->exam_type === 'mock') {
            return response()->json([
                'success' => false,
                'message' => 'Mock exam results cannot be approved.',
            ], 422);
        }

        $attempt->update([
            'approval_status' => $status,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $attempt->refresh();

        return response()->json([
            'success' => true,
            'message' => $message,
            'attempt' => [
                'id' => $attempt->id,
                'approval_status' => $attempt->approval_status,
                'approved_by' => $attempt->approved_by,
                'approved_at' => $attempt->approved_at,
                'score' => $attempt->score,
                'status' => $attempt->status,
            ],
        ]);
    }
}
