<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultsController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $now = now();
        $perPage = min(50, max(1, (int) $request->input('per_page', 10)));

        $exams = Exam::query()
            ->where('school_id', $student->school_id)
            ->where('exam_type', '!=', 'mock')
            ->where(function ($query) use ($student, $now) {
                $query->where(function ($past) use ($student, $now) {
                    $past->whereIn('status', ['published', 'closed'])
                        ->where(function ($modeQuery) {
                            $modeQuery->where('exam_mode', '!=', 'olympiad')
                                ->orWhereNull('exam_mode');
                        })
                        ->where('class', $student->grade)
                        ->whereHas('schedule', function ($q) use ($now) {
                            $q->where('end_at', '<=', $now);
                        });
                })->orWhereHas('attempts', function ($q) use ($student) {
                    $q->where('user_id', $student->id);
                });
            })
            ->with('schedule')
            ->latest()
            ->paginate($perPage);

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

    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);

        $attempts = ExamAttempt::query()
            ->with('exam')
            ->where('user_id', $student->id)
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->latest()
            ->get();

        $grouped = $attempts->groupBy(function (ExamAttempt $item) {
            return ($item->exam->title ?? '').'|'.($item->exam->academic_session ?? '');
        })->map(fn ($group) => $group->values())->all();

        return response()->json([
            'success' => true,
            'grouped' => $grouped,
        ]);
    }

    public function show(Request $request, int $attempt): JsonResponse
    {
        $student = $this->student($request);

        $firstAttempt = ExamAttempt::query()
            ->with('exam')
            ->where('id', $attempt)
            ->where('user_id', $student->id)
            ->firstOrFail();

        if ($firstAttempt->exam?->exam_type === 'mock') {
            return response()->json([
                'success' => false,
                'message' => 'Certificates and marksheets are not issued for mock exams.',
            ], 403);
        }

        if ($firstAttempt->approval_status !== 'approved') {
            return response()->json([
                'success' => true,
                'pending' => true,
                'status' => $firstAttempt->approval_status,
                'attempt' => $firstAttempt,
            ]);
        }

        $exam = $firstAttempt->exam;
        $allAttempts = ExamAttempt::query()
            ->with('exam')
            ->where('user_id', $student->id)
            ->whereHas('exam', function ($q) use ($exam) {
                $q->where('title', $exam->title)
                    ->where('academic_session', $exam->academic_session)
                    ->where('class', $exam->class);
            })
            ->where('approval_status', 'approved')
            ->get();

        if ($allAttempts->isEmpty()) {
            $allAttempts = collect([$firstAttempt]);
        }

        $school = School::query()->find($student->school_id);

        return response()->json([
            'success' => true,
            'pending' => false,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'grade' => $student->grade,
                'school_id' => $student->school_id,
            ],
            'school' => $school,
            'attempts' => $allAttempts,
        ]);
    }

    public function marksheet(Request $request, int $attempt): JsonResponse
    {
        $result = $this->show($request, $attempt);
        $payload = $result->getData(true);

        if (! ($payload['success'] ?? false) || ($payload['pending'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $payload['message'] ?? 'Marksheet is only available for approved results.',
            ], ($payload['pending'] ?? false) ? 422 : (int) $result->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'student' => $payload['student'],
            'school' => $payload['school'],
            'attempts' => $payload['attempts'],
        ]);
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
