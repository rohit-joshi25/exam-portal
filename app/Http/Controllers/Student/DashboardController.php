<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;

class DashboardController extends Controller
{
    public function index()
    {
        $student = Auth::user();
        $now = now();

        // Olympiad exams the student has actually paid/registered for.
        $registeredOlympiadIds = ExamRegistration::where('user_id', $student->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->pluck('exam_id');

        $upcomingExams = Exam::where('school_id', $student->school_id)
            ->where('status', 'published')
            ->where('exam_type', '!=', 'mock')
            ->where(function ($query) use ($student, $registeredOlympiadIds, $now) {
                // Regular (non-olympiad) exams: match the student's class.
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
                })
                    // Olympiad exams: only if the student is a paid registrant.
                    ->orWhereIn('id', $registeredOlympiadIds);
            })
            ->with(['schedule', 'attempts' => function ($q) use ($student) {
                $q->where('user_id', $student->id);
            }])
            ->latest()
            ->get();

        // Statistics (live exams only — mock is practice, not official results)
        $attempts = ExamAttempt::where('user_id', $student->id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->with('exam')
            ->get();

        $completedExamsCount = $attempts->count();
        $averageScore = $attempts
            ->map(fn (ExamAttempt $attempt) => $attempt->scorePercent())
            ->avg() ?? 0;

        // Recent Results (live exams only)
        $recentResults = ExamAttempt::with('exam')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->where('user_id', $student->id)
            ->whereNotNull('submitted_at')
            ->latest('submitted_at')
            ->take(5)
            ->get();

        return view('student.dashboard', compact('upcomingExams', 'completedExamsCount', 'averageScore', 'recentResults'));
    }

    public function systemCheck()
    {
        return view('student.system_check');
    }
}
