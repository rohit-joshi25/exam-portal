<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminExamSlotController extends Controller
{
    public function index(Request $request, Exam $exam): JsonResponse
    {
        if (! $this->adminOwnsExam($request, $exam)) {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        $slots = ExamSlot::query()
            ->where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'exam_id' => $exam->id,
            'data' => $slots,
        ]);
    }

    public function store(Request $request, Exam $exam): JsonResponse
    {
        if (! $this->adminOwnsExam($request, $exam)) {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);

        $sortOrder = (int) ExamSlot::query()->where('exam_id', $exam->id)->max('sort_order') + 1;

        $slot = ExamSlot::query()->create([
            ...$validated,
            'exam_id' => $exam->id,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Slot created successfully.',
            'slot' => $slot,
        ], 201);
    }

    public function update(Request $request, Exam $exam, ExamSlot $slot): JsonResponse
    {
        if (! $this->adminOwnsExam($request, $exam) || (int) $slot->exam_id !== (int) $exam->id) {
            return response()->json(['success' => false, 'message' => 'Slot not found.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $slot->update([
            ...$validated,
            'is_active' => array_key_exists('is_active', $validated)
                ? $request->boolean('is_active')
                : $slot->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Slot updated successfully.',
            'slot' => $slot->fresh(),
        ]);
    }

    public function destroy(Request $request, Exam $exam, ExamSlot $slot): JsonResponse
    {
        if (! $this->adminOwnsExam($request, $exam) || (int) $slot->exam_id !== (int) $exam->id) {
            return response()->json(['success' => false, 'message' => 'Slot not found.'], 404);
        }

        if ($slot->registrations()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a slot that already has registrations.',
            ], 422);
        }

        $slot->delete();

        return response()->json([
            'success' => true,
            'message' => 'Slot deleted.',
        ]);
    }

    private function adminOwnsExam(Request $request, Exam $exam): bool
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        return (int) $exam->school_id === (int) $admin->school_id;
    }
}
