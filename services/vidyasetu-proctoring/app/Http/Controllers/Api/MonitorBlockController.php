<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\ExamMonitorBlockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitorBlockController extends Controller
{
    public function __construct(
        private readonly ExamMonitorBlockService $blocks,
    ) {}

    public function index(Request $request, int $examId): JsonResponse
    {
        [$exam, $assigneeType] = $this->context($request, $examId);

        return response()->json(array_merge(
            ['success' => true],
            $this->blocks->pageData($exam, $assigneeType),
        ));
    }

    public function store(Request $request, int $examId): JsonResponse
    {
        [$exam, $assigneeType] = $this->context($request, $examId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => ['nullable', 'integer'],
            'attempt_ids' => ['nullable', 'array'],
            'attempt_ids.*' => ['integer'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
        ]);

        $block = $this->blocks->create($exam, $assigneeType, $data);

        return response()->json([
            'success' => true,
            'message' => 'Monitoring block created successfully.',
            'block' => $this->blocks->serializeBlock($block),
        ], 201);
    }

    public function update(Request $request, int $examId, int $blockId): JsonResponse
    {
        [$exam, $assigneeType] = $this->context($request, $examId);
        $block = ExamMonitorBlock::query()->findOrFail($blockId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => ['nullable', 'integer'],
        ]);

        $block = $this->blocks->update($exam, $block, $assigneeType, $data);

        return response()->json([
            'success' => true,
            'message' => 'Monitoring block updated successfully.',
            'block' => $this->blocks->serializeBlock($block),
        ]);
    }

    public function destroy(Request $request, int $examId, int $blockId): JsonResponse
    {
        [$exam] = $this->context($request, $examId);
        $block = ExamMonitorBlock::query()->findOrFail($blockId);
        $this->blocks->destroy($exam, $block);

        return response()->json([
            'success' => true,
            'message' => 'Monitoring block removed successfully.',
        ]);
    }

    public function moveAttempt(Request $request, int $examId, int $attemptId): JsonResponse
    {
        [$exam] = $this->context($request, $examId);
        $attempt = ExamAttempt::query()->findOrFail($attemptId);

        $data = $request->validate([
            'monitor_block_id' => ['nullable', 'integer'],
        ]);

        $this->blocks->moveAttempt(
            $exam,
            $attempt,
            isset($data['monitor_block_id']) ? (int) $data['monitor_block_id'] : null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Student moved successfully.',
        ]);
    }

    public function moveStudent(Request $request, int $examId, int $studentId): JsonResponse
    {
        [$exam] = $this->context($request, $examId);
        $student = User::query()->findOrFail($studentId);

        $data = $request->validate([
            'monitor_block_id' => ['nullable', 'integer'],
        ]);

        $this->blocks->moveStudent(
            $exam,
            $student,
            isset($data['monitor_block_id']) ? (int) $data['monitor_block_id'] : null,
        );

        return response()->json([
            'success' => true,
            'message' => 'Student block updated successfully.',
        ]);
    }

    public function bulkMoveStudents(Request $request, int $examId): JsonResponse
    {
        [$exam] = $this->context($request, $examId);

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer'],
            'monitor_block_id' => ['nullable', 'integer'],
        ]);

        $count = $this->blocks->bulkMoveStudents(
            $exam,
            $data['student_ids'],
            isset($data['monitor_block_id']) ? (int) $data['monitor_block_id'] : null,
        );

        return response()->json([
            'success' => true,
            'message' => $count.' students assigned successfully.',
            'count' => $count,
        ]);
    }

    public function autoAssign(Request $request, int $examId): JsonResponse
    {
        [$exam, $assigneeType] = $this->context($request, $examId);

        $data = $request->validate([
            'students_per_block' => ['required', 'integer', 'min:1', 'max:100'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer'],
        ]);

        $created = $this->blocks->autoAssign(
            $exam,
            $assigneeType,
            (int) $data['students_per_block'],
            array_map('intval', $data['assignee_ids'] ?? []),
        );

        return response()->json([
            'success' => true,
            'message' => 'Students auto-assigned into monitoring blocks successfully.',
            'blocks' => array_map(fn (ExamMonitorBlock $block) => $this->blocks->serializeBlock($block), $created),
        ]);
    }

    /**
     * @return array{0:\App\Models\Exam,1:class-string}
     */
    private function context(Request $request, int $examId): array
    {
        $actor = (string) $request->attributes->get('auth_actor', 'admin');

        if ($actor === 'superadmin') {
            $resolved = $this->blocks->resolveExamForSuperAdmin($examId);

            return [$resolved['exam'], $resolved['assignee_type']];
        }

        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        $resolved = $this->blocks->resolveExamForAdmin($admin, $examId);

        return [$resolved['exam'], $resolved['assignee_type']];
    }
}
