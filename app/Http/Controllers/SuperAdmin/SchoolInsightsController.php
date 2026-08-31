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

    /**
     * Auto-assign slots for paid olympiad registrations that still have no slot.
     */
    public function bulkAssignPaidNoSlot(Request $request, $school)
    {
        $schoolModel = School::query()->findOrFail($school);
        $validated = $request->validate([
            'registration_ids' => 'nullable|array',
            'registration_ids.*' => 'integer',
            'exam_id' => 'nullable|integer',
        ]);

        $query = \App\Models\ExamRegistration::query()
            ->with(['exam.slots'])
            ->whereHas('exam', fn ($q) => $q->where('school_id', $schoolModel->id))
            ->whereIn('payment_status', \App\Support\SuperAdmin\SchoolInsightsService::PAID_STATUSES)
            ->whereNull('exam_slot_id');

        if (! empty($validated['registration_ids'])) {
            $query->whereIn('id', $validated['registration_ids']);
        }
        if (! empty($validated['exam_id'])) {
            $query->where('exam_id', (int) $validated['exam_id']);
        }

        $regs = $query->orderBy('id')->get();
        if ($regs->isEmpty()) {
            return back()->with('error', 'No paid registrations without a slot matched your selection.');
        }

        $service = app(\App\Services\ExamRegistrationService::class);
        $assigned = 0;
        $skipped = 0;

        foreach ($regs->groupBy('exam_id') as $examId => $examRegs) {
            $slots = \App\Models\ExamSlot::query()
                ->where('exam_id', $examId)
                ->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($slots->isEmpty()) {
                $skipped += $examRegs->count();
                continue;
            }

            $slotIndex = 0;
            foreach ($examRegs as $reg) {
                $slot = $slots[$slotIndex % $slots->count()];
                $slotIndex++;
                $service->assignSlot($reg, (int) $slot->id, null);
                $assigned++;
            }
        }

        $message = "Assigned slots to {$assigned} registration(s).";
        if ($skipped > 0) {
            $message .= " Skipped {$skipped} (exam has no slots yet — create slots first).";
        }

        return redirect()
            ->route('superadmin.schools.360', ['school' => $schoolModel->id, 'tab' => 'olympiad'])
            ->with($assigned > 0 ? 'success' : 'error', $message);
    }
}
