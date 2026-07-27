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

            return back()->with('error', $result['body']['message'] ?? 'Unable to load dashboard from student service.');
        } catch (StudentServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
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
