<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamMonitorBlockController extends Controller
{
    private function ensureSchoolAdmin()
    {
        if (auth('admin')->user()->role !== Admin::ROLE_SCHOOL_ADMIN) {
            abort(403, 'Only School Admin can manage monitoring blocks.');
        }
    }

    public function index($examId)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::with([
            'monitorBlocks' => fn($q) => $q->where('assignee_type', Admin::class),
            'monitorBlocks.assignee',
            'monitorBlocks.attempts.user',
            'monitorBlocks.students',
            'attempts.user',
            'attempts.monitorBlock',
        ])->where('school_id', $admin->school_id)->findOrFail($examId);

        $rosterStudents = User::where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->where('grade', $exam->class)
            ->orderBy('name')
            ->get();

        $attemptsByUser = ExamAttempt::where('exam_id', $exam->id)
            ->get()
            ->keyBy('user_id');

        $assignableMonitors = Admin::where('school_id', $admin->school_id)
            ->whereIn('role', [
                Admin::ROLE_SCHOOL_ADMIN,
                Admin::ROLE_SUB_ADMIN,
                Admin::ROLE_INVIGILATOR,
                Admin::ROLE_STAFF,
            ])
            ->orderBy('name')
            ->get();

        return view('admin.exams.monitor-blocks', compact('exam', 'assignableMonitors', 'rosterStudents', 'attemptsByUser'));
    }

    public function store(Request $request, $examId)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
            ],
            'attempt_ids' => ['nullable', 'array'],
            'attempt_ids.*' => [
                Rule::exists('exam_attempts', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'student')
                    ->where('school_id', $admin->school_id)
                    ->where('grade', $exam->class)),
            ],
        ]);

        $block = ExamMonitorBlock::create([
            'exam_id' => $exam->id,
            'name' => $request->name,
            'assignee_type' => Admin::class,
            'assignee_id' => $request->assignee_id,
        ]);

        $studentIds = collect($request->input('student_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (!empty($studentIds)) {
            \DB::table('exam_monitor_block_student')
                ->join('exam_monitor_blocks', 'exam_monitor_blocks.id', '=', 'exam_monitor_block_student.exam_monitor_block_id')
                ->where('exam_monitor_blocks.exam_id', $exam->id)
                ->whereIn('exam_monitor_block_student.user_id', $studentIds)
                ->delete();

            $block->students()->syncWithoutDetaching($studentIds);

            ExamAttempt::where('exam_id', $exam->id)
                ->whereIn('user_id', $studentIds)
                ->update(['monitor_block_id' => $block->id]);
        }

        if ($request->filled('attempt_ids')) {
            ExamAttempt::whereIn('id', $request->attempt_ids)
                ->where('exam_id', $exam->id)
                ->update(['monitor_block_id' => $block->id]);
        }

        return back()->with('success', 'Monitoring block created successfully.');
    }

    public function update(Request $request, $examId, ExamMonitorBlock $block)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
            ],
        ]);

        $block->update([
            'name' => $request->name,
            'assignee_type' => Admin::class,
            'assignee_id' => $request->assignee_id,
        ]);

        return back()->with('success', 'Monitoring block updated successfully.');
    }

    public function moveAttempt(Request $request, $examId, ExamAttempt $attempt)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($attempt->exam_id === $exam->id, 404);

        $request->validate([
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        $attempt->update([
            'monitor_block_id' => $request->monitor_block_id,
        ]);

        return back()->with('success', 'Student moved successfully.');
    }

    public function moveStudent(Request $request, $examId, User $student)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless(
            $student->role === 'student'
            && (int) $student->school_id === (int) $admin->school_id
            && (string) $student->grade === (string) $exam->class,
            404
        );

        $request->validate([
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        \DB::table('exam_monitor_block_student')
            ->join('exam_monitor_blocks', 'exam_monitor_blocks.id', '=', 'exam_monitor_block_student.exam_monitor_block_id')
            ->where('exam_monitor_blocks.exam_id', $exam->id)
            ->where('exam_monitor_block_student.user_id', $student->id)
            ->delete();

        if ($request->filled('monitor_block_id')) {
            $block = ExamMonitorBlock::where('exam_id', $exam->id)->findOrFail($request->monitor_block_id);
            $block->students()->syncWithoutDetaching([$student->id]);
        }

        ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->update(['monitor_block_id' => $request->monitor_block_id]);

        return back()->with('success', 'Student block updated successfully.');
    }

    public function bulkMoveStudents(Request $request, $examId)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'student')
                    ->where('school_id', $admin->school_id)
                    ->where('grade', $exam->class)),
            ],
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        archive_bulk_payload((int) $admin->school_id, 'monitor-bulk-move-students', [
            'exam_id' => $exam->id,
            'student_ids' => $request->input('student_ids'),
            'monitor_block_id' => $request->input('monitor_block_id'),
        ], (int) $admin->id);

        $studentIds = collect($request->input('student_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        \DB::table('exam_monitor_block_student')
            ->join('exam_monitor_blocks', 'exam_monitor_blocks.id', '=', 'exam_monitor_block_student.exam_monitor_block_id')
            ->where('exam_monitor_blocks.exam_id', $exam->id)
            ->whereIn('exam_monitor_block_student.user_id', $studentIds)
            ->delete();

        if ($request->filled('monitor_block_id')) {
            $block = ExamMonitorBlock::where('exam_id', $exam->id)->findOrFail($request->monitor_block_id);
            $block->students()->syncWithoutDetaching($studentIds);
        }

        ExamAttempt::where('exam_id', $exam->id)
            ->whereIn('user_id', $studentIds)
            ->update(['monitor_block_id' => $request->monitor_block_id]);

        return back()->with('success', count($studentIds) . ' students assigned successfully.');
    }

    public function autoAssign(Request $request, $examId)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $request->validate([
            'students_per_block' => ['required', 'integer', 'min:1', 'max:100'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => [
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
            ],
        ]);

        archive_bulk_payload((int) $admin->school_id, 'monitor-auto-assign', [
            'exam_id' => $exam->id,
            'students_per_block' => (int) $request->input('students_per_block'),
            'assignee_ids' => $request->input('assignee_ids', []),
        ], (int) $admin->id);

        $students = User::where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->where('grade', $exam->class)
            ->orderBy('id')
            ->get()
            ->values();

        ExamAttempt::where('exam_id', $exam->id)->update(['monitor_block_id' => null]);
        ExamMonitorBlock::where('exam_id', $exam->id)->where('assignee_type', Admin::class)->delete();

        $chunks = $students->chunk((int) $request->students_per_block);
        $assigneeIds = array_values($request->input('assignee_ids', []));

        foreach ($chunks as $index => $chunk) {
            $block = ExamMonitorBlock::create([
                'exam_id' => $exam->id,
                'name' => 'Block ' . $this->alphabetLabel($index + 1),
                'assignee_type' => Admin::class,
                'assignee_id' => !empty($assigneeIds) ? $assigneeIds[$index % count($assigneeIds)] : null,
            ]);

            $studentIds = $chunk->pluck('id')->all();
            $block->students()->syncWithoutDetaching($studentIds);

            ExamAttempt::where('exam_id', $exam->id)
                ->whereIn('user_id', $studentIds)
                ->update([
                'monitor_block_id' => $block->id,
            ]);
        }

        return back()->with('success', 'Students auto-assigned into monitoring blocks successfully.');
    }

    public function destroy($examId, ExamMonitorBlock $block)
    {
        $this->ensureSchoolAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        ExamAttempt::where('monitor_block_id', $block->id)->update(['monitor_block_id' => null]);
        $block->students()->detach();
        $block->delete();

        return back()->with('success', 'Monitoring block removed successfully.');
    }

    private function alphabetLabel(int $position): string
    {
        $label = '';

        while ($position > 0) {
            $position--;
            $label = chr(65 + ($position % 26)) . $label;
            $position = intdiv($position, 26);
        }

        return $label;
    }
}
