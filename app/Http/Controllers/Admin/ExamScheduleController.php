<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Support\ExamPayloadCache;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ExamScheduleController extends Controller
{
    public function create($id)
    {
        return redirect()->route('admin.exams.setup', ['id' => $id, 'step' => 'schedule']);
    }

    public function store(Request $request, $id)
    {
        $request->validate([
            'start_at' => 'required',
            'end_at' => 'required',
        ]);

        $startAt = Carbon::parse($request->start_at);
        $endAt = Carbon::parse($request->end_at);

        if ($endAt->lte($startAt)) {
            return back()
                ->withErrors(['end_at' => 'End time must be after start time'])
                ->withInput();
        }

        $admin = auth('admin')->user();

        $exam = Exam::where('school_id', $admin->school_id)
            ->findOrFail($id);

        $data = [
            'start_at' => $startAt,
            'end_at' => $endAt,
            'late_entry_allowed' => $request->boolean('late_entry_allowed'),
            'late_entry_minutes' => $request->input('late_entry_minutes', 0),
            'max_attempts' => $request->input('max_attempts', 1),
        ];

        if ($exam->schedule) {
            $exam->schedule->update($data);
        } else {
            $exam->schedule()->create($data);
        }

        $exam->refresh();

        if ($request->boolean('publish_now')) {
            if (empty($exam->selected_questions)) {
                return back()->with('error', 'Attach questions before publishing.');
            }

            $exam->update(['status' => 'published']);
            ExamPayloadCache::warm($exam->fresh());

            return redirect()
                ->route('admin.exams.show', $exam->id)
                ->with('success', 'Exam scheduled and published successfully.');
        }

        return redirect()
            ->route('admin.exams.show', $exam->id)
            ->with('success', 'Exam schedule saved. Publish when ready.');
    }


}



