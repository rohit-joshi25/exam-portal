<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $now = now();

        $registeredOlympiadIds = ExamRegistration::query()
            ->where('user_id', $student->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->pluck('exam_id');

        $upcomingExams = Exam::query()
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->where('exam_type', '!=', 'mock')
            ->where(function ($query) use ($student, $registeredOlympiadIds, $now) {
                $query->where(function ($regularQuery) use ($student, $now) {
                    $regularQuery->where(function ($modeQuery) {
                        $modeQuery->where('exam_mode', '!=', 'olympiad')
                            ->orWhereNull('exam_mode');
                    })
                        ->where('class', $student->grade)
                        ->where(function ($scheduleQuery) use ($now) {
                            $scheduleQuery->whereHas('schedule', function ($q) use ($now) {
                                $q->where('end_at', '>', $now);
                            })->orWhereDoesntHave('schedule');
                        });
                })->orWhereIn('id', $registeredOlympiadIds);
            })
            ->with(['schedule', 'attempts' => function ($q) use ($student) {
                $q->where('user_id', $student->id);
            }])
            ->latest()
            ->get();

        $attempts = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->get();

        $recentResults = ExamAttempt::query()
            ->with('exam')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->where('user_id', $student->id)
            ->whereNotNull('submitted_at')
            ->latest('submitted_at')
            ->take(5)
            ->get();

        return response()->json([
            'success' => true,
            'upcoming_exams' => $upcomingExams,
            'completed_exams_count' => $attempts->count(),
            'average_score' => round((float) ($attempts->avg('score') ?? 0), 2),
            'recent_results' => $recentResults,
        ]);
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
