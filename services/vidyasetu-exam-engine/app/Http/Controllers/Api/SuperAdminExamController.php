<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamMonitorBlock;
use App\Models\SuperAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuperAdminExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = $request->attributes->get('auth_user');

        Exam::query()
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) {
                $q->where('end_at', '<=', now());
            })
            ->update(['status' => 'closed']);

        $query = Exam::query()->with(['schedule', 'school:id,name']);

        if ($superAdmin->isSubSuperAdmin()) {
            $query->whereHas('monitorBlocks', function ($blockQuery) use ($superAdmin) {
                $blockQuery->where('assignee_type', SuperAdmin::class)
                    ->where('assignee_id', $superAdmin->id);
            });
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }

        if ($request->filled('filter')) {
            $now = now();
            switch ($request->string('filter')->toString()) {
                case 'live':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '<=', $now)
                                ->where('end_at', '>=', $now);
                        });
                    break;
                case 'upcoming':
                    $query->where('status', 'published')
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('start_at', '>', $now);
                        });
                    break;
                case 'closed':
                    $query->where('status', 'closed');
                    break;
            }
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $exams = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $exams->items(),
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function show(Request $request, Exam $exam): JsonResponse
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = $request->attributes->get('auth_user');

        if (! $this->canAccessExam($superAdmin, $exam)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $exam->load(['schedule', 'school:id,name']);

        return response()->json([
            'success' => true,
            'exam' => $exam,
        ]);
    }

    public function forceClose(Request $request, Exam $exam): JsonResponse
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = $request->attributes->get('auth_user');

        if (! $this->canAccessExam($superAdmin, $exam)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $exam->update(['status' => 'closed']);
        \App\Support\ExamPayloadCache::forget($exam->id);

        return response()->json([
            'success' => true,
            'message' => 'Exam force closed successfully.',
            'exam' => $exam->fresh()->load('schedule'),
        ]);
    }

    private function canAccessExam(SuperAdmin $superAdmin, Exam $exam): bool
    {
        if ($superAdmin->isMainSuperAdmin()) {
            return true;
        }

        return ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->where('assignee_id', $superAdmin->id)
            ->exists();
    }
}
