<?php

namespace App\Http\Middleware;

use App\Models\ExamAttempt;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce per-attempt session_token so parallel tabs/devices cannot share an attempt.
 * Expects JWT auth to have set auth_user (student) on the request.
 */
class EnsureExamSessionIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') && ! $request->isMethod('put') && ! $request->isMethod('patch')) {
            return $next($request);
        }

        $student = $request->attributes->get('auth_user');
        if (! $student instanceof User) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $exam = $request->route('exam');
        $examId = is_object($exam) ? (int) $exam->id : (int) $request->route('exam');
        $token = $request->input('session_token') ?? $request->header('X-Session-Token');

        if ($examId < 1 || $token === null || $token === '') {
            return response()->json(['message' => 'Session token missing.'], 400);
        }

        $attempt = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->where('exam_id', $examId)
            ->first();

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        if ((int) $attempt->school_id !== (int) $student->school_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($attempt->session_token !== $token) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Exam opened in another tab.',
                'status' => 'terminated',
                'reason' => 'Session conflict',
            ], 409);
        }

        $request->attributes->set('exam_attempt', $attempt);

        return $next($request);
    }
}
