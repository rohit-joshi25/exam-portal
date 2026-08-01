<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ElearningController extends StudentController
{
    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/elearning', $request->query());
        } catch (RuntimeException $e) {
            return view('student.elearning.index', [
                'classes' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.elearning.index', [
            'classes' => web_collect($body['classes'] ?? $body['data'] ?? []),
            'loadError' => null,
        ]);
    }

    public function classLessons(Request $request, string $class): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/elearning/classes/'.$class, $request->query());
        } catch (RuntimeException $e) {
            return view('student.elearning.lessons', [
                'class' => $class,
                'lessons' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.elearning.lessons', [
            'class' => $class,
            'lessons' => web_collect($body['lessons'] ?? $body['data'] ?? []),
            'loadError' => null,
        ]);
    }
}
