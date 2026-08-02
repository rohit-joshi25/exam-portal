<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\Elearning;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StudentElearningController extends Controller
{
    public function __construct(
        private readonly StudentServiceClient $students,
    ) {}

    public function index(Request $request)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->studentElearningClasses(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                );

                $this->syncStudentRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $classes = collect($result['body']['classes'] ?? [])
                        ->map(fn ($row) => (object) (is_array($row) ? $row : ['class_id' => $row]));

                    return view('student.elearning.index', compact('classes'));
                }

                Log::warning('Student elearning classes micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning classes, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = Auth::user();
        $studentGrade = trim($student->grade ?? '');

        $classes = collect();
        if ($studentGrade) {
            $hasClassContent = Elearning::where('class_id', $studentGrade)->exists();

            if ($hasClassContent) {
                $classes = collect([(object) ['class_id' => $studentGrade]]);
            }
        }

        return view('student.elearning.index', compact('classes'));
    }

    public function classLessons(Request $request, $class)
    {
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->studentElearningLessons(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    (string) $class,
                );

                $this->syncStudentRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 403) {
                    abort(403, $result['body']['message'] ?? 'You are not authorized to view this class content.');
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $lessons = collect($result['body']['lessons'] ?? [])->map(function (array $row): Elearning {
                        $lesson = new Elearning;
                        $lesson->forceFill($row);
                        $lesson->exists = true;

                        return $lesson;
                    });

                    return view('student.elearning.lessons', compact('lessons', 'class'));
                }

                Log::warning('Student elearning lessons micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for elearning lessons, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $student = Auth::user();
        $studentGrade = trim($student->grade ?? '');

        // Security check: student can only access their own class lessons.
        if ($studentGrade !== trim($class)) {
            abort(403, 'You are not authorized to view this class content.');
        }

        $lessons = Elearning::where('class_id', $class)->latest()->get();

        return view('student.elearning.lessons', compact('lessons', 'class'));
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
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
