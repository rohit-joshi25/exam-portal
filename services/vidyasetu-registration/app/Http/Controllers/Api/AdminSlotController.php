<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSlotController extends Controller
{
    public function index(Request $request, int $examId): JsonResponse
    {
        $exam = $this->scopedExam($request, $examId);
        $slots = ExamSlot::query()
            ->where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->orderBy('start_at')
            ->get();

        return response()->json(['success' => true, 'data' => $slots]);
    }

    public function store(Request $request, int $examId): JsonResponse
    {
        $exam = $this->scopedExam($request, $examId);
        $validated = $this->validateSlot($request);
        $slot = ExamSlot::query()->create([
            ...$validated,
            'exam_id' => $exam->id,
        ]);

        return response()->json(['success' => true, 'slot' => $slot], 201);
    }

    public function update(Request $request, int $examId, int $slotId): JsonResponse
    {
        $exam = $this->scopedExam($request, $examId);
        $slot = ExamSlot::query()->where('exam_id', $exam->id)->whereKey($slotId)->firstOrFail();
        $slot->forceFill($this->validateSlot($request, false))->save();

        return response()->json(['success' => true, 'slot' => $slot->fresh()]);
    }

    public function destroy(Request $request, int $examId, int $slotId): JsonResponse
    {
        $exam = $this->scopedExam($request, $examId);
        $slot = ExamSlot::query()->where('exam_id', $exam->id)->whereKey($slotId)->firstOrFail();
        $slot->delete();

        return response()->json(['success' => true, 'message' => 'Slot deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSlot(Request $request, bool $creating = true): array
    {
        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function scopedExam(Request $request, int $examId): Exam
    {
        $admin = $request->attributes->get('auth_user');
        abort_unless($admin instanceof Admin, 403);

        return Exam::query()
            ->whereKey($examId)
            ->where('school_id', $admin->school_id)
            ->firstOrFail();
    }
}
