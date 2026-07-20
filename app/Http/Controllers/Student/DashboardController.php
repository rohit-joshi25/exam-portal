<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        try {
            $result = $this->students->dashboard(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $body = $result['body'];
                $upcomingExams = collect($body['upcoming_exams'] ?? [])->map(fn (array $row) => exam_from_micro_row($row));
                $recentResults = collect($body['recent_results'] ?? [])->map(function (array $row) {
                    $exam = $row['exam'] ?? null;
                    unset($row['exam']);
                    $attempt = (new ExamAttempt)->newFromBuilder($row);
                    if (is_array($exam)) {
                        $attempt->setRelation('exam', exam_from_micro_row($exam));
                    }

                    return $attempt;
                });

                return view('student.dashboard', [
                    'upcomingExams' => $upcomingExams,
                    'completedExamsCount' => (int) ($body['completed_exams_count'] ?? 0),
                    'averageScore' => (float) ($body['average_score'] ?? 0),
                    'recentResults' => $recentResults,
                ]);
            }

            Log::warning('Student dashboard micro call failed, falling back to DB', [
                'status' => $result['status'] ?? null,
            ]);
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for dashboard, falling back to DB', [
                'message' => $e->getMessage(),
            ]);
        }

        $student = Auth::user();
        $now = now();

        $registeredOlympiadIds = ExamRegistration::where('user_id', $student->id)
            ->whereIn('payment_status', [ExamRegistration::PAYMENT_PAID, ExamRegistration::PAYMENT_ADMIN_PAID])
            ->pluck('exam_id');

        $upcomingExams = Exam::where('school_id', $student->school_id)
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
                })
                    ->orWhereIn('id', $registeredOlympiadIds);
            })
            ->with(['schedule', 'attempts' => function ($q) use ($student) {
                $q->where('user_id', $student->id);
            }])
            ->latest()
            ->get();

        $attempts = ExamAttempt::where('user_id', $student->id)
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->get();

        $completedExamsCount = $attempts->count();
        $averageScore = $attempts->avg('score') ?? 0;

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

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
