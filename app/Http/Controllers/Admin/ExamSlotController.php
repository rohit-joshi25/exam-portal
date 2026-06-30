<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSlot;
use Illuminate\Http\Request;

class ExamSlotController extends Controller
{
    public function index($examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        $slots = ExamSlot::withCount([
            'registrations as paid_count' => function ($query) {
                $query->whereIn('payment_status', ['paid', 'admin_paid']);
            },
        ])->where('exam_id', $exam->id)->orderBy('sort_order')->get();

        return view('admin.exams.slots.index', compact('exam', 'slots'));
    }

    public function store(Request $request, $examId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        $sortOrder = ExamSlot::where('exam_id', $exam->id)->max('sort_order') + 1;

        ExamSlot::create(array_merge($validated, [
            'exam_id' => $exam->id,
            'sort_order' => $sortOrder,
        ]));

        return back()->with('success', 'Slot created successfully.');
    }

    public function update(Request $request, $examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($slot->exam_id === $exam->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'is_active' => 'nullable|boolean',
        ]);

        $slot->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Slot updated successfully.');
    }

    public function destroy($examId, ExamSlot $slot)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);
        abort_unless($slot->exam_id === $exam->id, 404);

        if ($slot->registrations()->exists()) {
            return back()->with('error', 'Cannot delete a slot that already has registrations.');
        }

        $slot->delete();

        return back()->with('success', 'Slot deleted.');
    }
}
