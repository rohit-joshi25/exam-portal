<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends StudentController
{
    public function show(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/profile');
            $student = web_object($body['student'] ?? $body['profile'] ?? $body['user'] ?? []);
        } catch (RuntimeException $e) {
            return view('student.profile', [
                'student' => student_user(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.profile', [
            'student' => $student ?? student_user(),
            'loadError' => null,
        ]);
    }
}
