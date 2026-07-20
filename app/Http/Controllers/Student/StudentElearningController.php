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
        try {
            $result = $this->students->elearningIndex(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $classes = collect($result['body']['classes'] ?? [])
                    ->map(fn (array $row) => (object) $row);

                return view('student.elearning.index', compact('classes'));
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for elearning index', ['message' => $e->getMessage()]);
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
        try {
            $result = $this->students->elearningClass(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                (string) $class,
            );
            $this->syncStudentRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                $lessons = collect($result['body']['lessons'] ?? [])
                    ->map(fn (array $row) => (new Elearning)->newFromBuilder($row));

                return view('student.elearning.lessons', [
                    'lessons' => $lessons,
                    'class' => $result['body']['class'] ?? $class,
                ]);
            }

            if (($result['status'] ?? 0) === 403) {
                abort(403, $result['body']['message'] ?? 'You are not authorized to view this class content.');
            }
        } catch (StudentServiceException $e) {
            Log::warning('Student service unavailable for elearning class', ['message' => $e->getMessage()]);
        }

        $student = Auth::user();
        $studentGrade = trim($student->grade ?? '');

        if ($studentGrade !== trim($class)) {
            abort(403, 'You are not authorized to view this class content.');
        }

        $lessons = Elearning::where('class_id', $class)->latest()->get();

        return view('student.elearning.lessons', compact('lessons', 'class'));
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
