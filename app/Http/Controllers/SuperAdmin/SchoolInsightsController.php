<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Support\SuperAdmin\SchoolInsightsService;
use Illuminate\Http\Request;

class SchoolInsightsController extends Controller
{
    public function __construct(
        private readonly SchoolInsightsService $insights,
    ) {}

    public function school360(Request $request, $school)
    {
        $schoolModel = School::query()->findOrFail($school);
        $tab = $request->query('tab', 'overview');
        $allowed = ['overview', 'students', 'exams', 'usage', 'olympiad', 'integrity', 'support', 'staff'];
        if (! in_array($tab, $allowed, true)) {
            $tab = 'overview';
        }

        $data = $this->insights->school360($schoolModel);

        return view('superadmin.schools.school-360', array_merge($data, ['tab' => $tab]));
    }

    public function olympiad()
    {
        $data = $this->insights->platformOlympiad();

        return view('superadmin.schools.insights.olympiad', $data);
    }

    public function health()
    {
        $data = $this->insights->platformHealth();

        return view('superadmin.schools.insights.health', $data);
    }

    public function integrity()
    {
        $data = $this->insights->platformIntegrity();

        return view('superadmin.schools.insights.integrity', $data);
    }

    public function examUsage()
    {
        $data = $this->insights->platformExamUsage();

        return view('superadmin.schools.insights.exam-usage', $data);
    }
}
