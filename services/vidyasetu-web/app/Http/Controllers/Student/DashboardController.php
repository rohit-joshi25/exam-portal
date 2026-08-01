<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DashboardController extends StudentController
{
    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/dashboard');
        } catch (RuntimeException $e) {
            return view('student.dashboard', [
                'upcomingExams' => collect(),
                'completedExamsCount' => 0,
                'averageScore' => 0,
                'recentResults' => collect(),
                'loadError' => $e->getMessage(),
            ]);
        }

        return view('student.dashboard', [
            'upcomingExams' => web_collect($body['upcoming_exams'] ?? []),
            'completedExamsCount' => (int) ($body['completed_exams_count'] ?? 0),
            'averageScore' => (float) ($body['average_score'] ?? 0),
            'recentResults' => web_collect($body['recent_results'] ?? []),
            'loadError' => null,
        ]);
    }

    public function systemCheck(): View
    {
        return view('student.system_check');
    }
}
