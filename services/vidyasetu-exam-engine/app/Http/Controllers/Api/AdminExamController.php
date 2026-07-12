<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        Exam::query()
            ->where('school_id', $admin->school_id)
            ->where('status', 'published')
            ->whereHas('schedule', function ($q) {
                $q->where('end_at', '<=', now());
            })
            ->update(['status' => 'closed']);

        $query = Exam::query()
            ->with('schedule')
            ->where('school_id', $admin->school_id);

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            $query->whereHas('monitorBlocks', function ($blockQuery) use ($admin) {
                $blockQuery->where('assignee_type', Admin::class)
                    ->where('assignee_id', $admin->id);
            });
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
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        if ((int) $exam->school_id !== (int) $admin->school_id) {
            return response()->json([
                'success' => false,
                'message' => 'Exam not found.',
            ], 404);
        }

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            $allowed = $exam->monitorBlocks()
                ->where('assignee_type', Admin::class)
                ->where('assignee_id', $admin->id)
                ->exists();

            if (! $allowed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam not found.',
                ], 404);
            }
        }

        $exam->load('schedule');

        return response()->json([
            'success' => true,
            'exam' => $exam,
        ]);
    }
}
