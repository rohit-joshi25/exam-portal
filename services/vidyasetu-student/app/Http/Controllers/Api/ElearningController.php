<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Elearning;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ElearningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $studentGrade = trim((string) ($student->grade ?? ''));

        $classes = [];
        if ($studentGrade !== '' && Elearning::query()->where('class_id', $studentGrade)->exists()) {
            $classes[] = ['class_id' => $studentGrade];
        }

        return response()->json([
            'success' => true,
            'classes' => $classes,
        ]);
    }

    public function classLessons(Request $request, string $class): JsonResponse
    {
        $student = $this->student($request);
        $studentGrade = trim((string) ($student->grade ?? ''));

        if ($studentGrade !== trim($class)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to view this class content.',
            ], 403);
        }

        $lessons = Elearning::query()->where('class_id', $class)->latest()->get();

        return response()->json([
            'success' => true,
            'class' => $class,
            'lessons' => $lessons,
        ]);
    }

    private function student(Request $request): User
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
