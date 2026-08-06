<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DashboardController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        $defaults = [
            'totalStudents' => 0,
            'upcomingExams' => 0,
            'liveExams' => 0,
            'pendingEvaluations' => 0,
            'violationAlerts' => 0,
            'recentActivities' => collect(),
        ];

        try {
            $body = $this->bffGet($request, '/api/v1/dashboard');
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.dashboard', $defaults);
        }

        $analytics = is_array($body['analytics'] ?? null) ? $body['analytics'] : [];
        $stats = is_array($analytics['stats'] ?? null) ? $analytics['stats'] : [];

        $activities = $analytics['recent_activities'] ?? $analytics['recent_attempts'] ?? [];
        $recentActivities = collect(is_array($activities) ? $activities : [])->map(function ($row) {
            $row = is_array($row) ? $row : [];
            $user = is_array($row['user'] ?? null) ? $row['user'] : ['name' => $row['student_name'] ?? 'Unknown'];
            $exam = is_array($row['exam'] ?? null) ? $row['exam'] : ['title' => $row['exam_title'] ?? 'N/A'];

            return web_object([
                'status' => $row['status'] ?? 'started',
                'updated_at' => $row['updated_at'] ?? $row['created_at'] ?? null,
                'exam_id' => $row['exam_id'] ?? ($exam['id'] ?? null),
                'user' => web_object($user),
                'exam' => web_object($exam),
            ]);
        });

        return view('admin.dashboard', [
            'totalStudents' => (int) ($stats['total_students'] ?? $analytics['total_students'] ?? 0),
            'upcomingExams' => (int) ($stats['upcoming_exams'] ?? $analytics['upcoming_exams'] ?? 0),
            'liveExams' => (int) ($stats['live_exams'] ?? $analytics['live_exams'] ?? 0),
            'pendingEvaluations' => (int) ($stats['pending_evaluations'] ?? $analytics['pending_evaluations'] ?? 0),
            'violationAlerts' => (int) ($stats['violation_alerts'] ?? $analytics['violation_alerts'] ?? 0),
            'recentActivities' => $recentActivities,
        ]);
    }
}
