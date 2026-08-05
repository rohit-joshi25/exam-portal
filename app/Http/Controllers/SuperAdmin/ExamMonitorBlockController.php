<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\Proctoring\ProctoringServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ExamMonitorBlockController extends Controller
{
    public function __construct(
        private readonly ProctoringServiceClient $proctoring,
    ) {}

    public function index($examId)
    {
        $exam = Exam::with([
            'monitorBlocks' => fn ($q) => $q->where('assignee_type', SuperAdmin::class),
            'monitorBlocks.attempts.user',
            'monitorBlocks.students',
            'attempts.user',
            'attempts.monitorBlock',
            'school',
        ])->findOrFail($examId);

        $rosterStudents = User::where('role', 'student')
            ->where('school_id', $exam->school_id)
            ->where('grade', $exam->class)
            ->orderBy('name')
            ->get();

        $attemptsByUser = ExamAttempt::where('exam_id', $exam->id)
            ->get()
            ->keyBy('user_id');

        $assignableSubSuperAdmins = SuperAdmin::where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (SuperAdmin $user) => $user->canAccessSection('live_monitoring'))
            ->values();

        return view('superadmin.exams.monitor-blocks', compact('exam', 'assignableSubSuperAdmins', 'rosterStudents', 'attemptsByUser'));
    }

    public function store(Request $request, $examId)
    {
        $exam = Exam::findOrFail($examId);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('super_admins', 'id')->where(fn ($query) => $query->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)),
            ],
            'attempt_ids' => ['nullable', 'array'],
            'attempt_ids.*' => [
                Rule::exists('exam_attempts', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'student')
                    ->where('school_id', $exam->school_id)
                    ->where('grade', $exam->class)),
            ],
        ]);

        try {
            $result = $this->proctoring->superAdminCreateMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                [
                    'name' => $request->name,
                    'assignee_id' => $request->assignee_id,
                    'attempt_ids' => $request->input('attempt_ids', []),
                    'student_ids' => $request->input('student_ids', []),
                ],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Monitoring block created successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to create monitoring block.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA monitor-block store unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $block = ExamMonitorBlock::create([
            'exam_id' => $exam->id,
            'name' => $request->name,
            'assignee_type' => SuperAdmin::class,
            'assignee_id' => $request->assignee_id,
        ]);

        $studentIds = collect($request->input('student_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (! empty($studentIds)) {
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
        $exam = Exam::findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('super_admins', 'id')->where(fn ($query) => $query->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)),
            ],
        ]);

        try {
            $result = $this->proctoring->superAdminUpdateMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                (int) $block->id,
                [
                    'name' => $request->name,
                    'assignee_id' => $request->assignee_id,
                ],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Monitoring block updated successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to update monitoring block.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA monitor-block update unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $block->update([
            'name' => $request->name,
            'assignee_type' => SuperAdmin::class,
            'assignee_id' => $request->assignee_id,
        ]);

        return back()->with('success', 'Monitoring block updated successfully.');
    }

    public function moveAttempt(Request $request, $examId, ExamAttempt $attempt)
    {
        $exam = Exam::findOrFail($examId);

        abort_unless($attempt->exam_id === $exam->id, 404);

        $request->validate([
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        try {
            $result = $this->proctoring->superAdminMoveAttemptMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                (int) $attempt->id,
                ['monitor_block_id' => $request->monitor_block_id],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Student moved successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to move student.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA moveAttempt unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $attempt->update([
            'monitor_block_id' => $request->monitor_block_id,
        ]);

        return back()->with('success', 'Student moved successfully.');
    }

    public function moveStudent(Request $request, $examId, User $student)
    {
        $exam = Exam::findOrFail($examId);

        abort_unless(
            $student->role === 'student'
            && (int) $student->school_id === (int) $exam->school_id
            && (string) $student->grade === (string) $exam->class,
            404
        );

        $request->validate([
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        try {
            $result = $this->proctoring->superAdminMoveStudentMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                (int) $student->id,
                ['monitor_block_id' => $request->monitor_block_id],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Student block updated successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to update student block.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA moveStudent unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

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
        $exam = Exam::findOrFail($examId);

        $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'student')
                    ->where('school_id', $exam->school_id)
                    ->where('grade', $exam->class)),
            ],
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        archive_bulk_payload((int) $exam->school_id, 'monitor-bulk-move-students', [
            'exam_id' => $exam->id,
            'student_ids' => $request->input('student_ids'),
            'monitor_block_id' => $request->input('monitor_block_id'),
            'scope' => 'superadmin',
        ], (int) auth('superadmin')->id());

        $payload = $request->only(['student_ids', 'monitor_block_id']);
        $redirect = $this->tryProctoring(
            $request,
            fn (string $token, string $refresh) => $this->proctoring->superAdminBulkMoveStudentsMonitorBlock($token, $refresh, (int) $examId, $payload),
            [200],
        );
        if ($redirect !== null) {
            return $redirect;
        }

        $studentIds = collect($request->input('student_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        try {
            $result = $this->proctoring->superAdminBulkMoveStudentsMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                [
                    'student_ids' => $studentIds,
                    'monitor_block_id' => $request->monitor_block_id,
                ],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? (count($studentIds).' students assigned successfully.'));
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to assign students.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA bulkMoveStudents unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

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

        return back()->with('success', count($studentIds).' students assigned successfully.');
    }

    public function autoAssign(Request $request, $examId)
    {
        $exam = Exam::findOrFail($examId);

        $request->validate([
            'students_per_block' => ['required', 'integer', 'min:1', 'max:100'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => [
                Rule::exists('super_admins', 'id')->where(fn ($query) => $query->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)),
            ],
        ]);

        try {
            $result = $this->proctoring->superAdminAutoAssignMonitorBlocks(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                [
                    'students_per_block' => (int) $request->students_per_block,
                    'assignee_ids' => array_values($request->input('assignee_ids', [])),
                ],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Students auto-assigned into monitoring blocks successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to auto-assign blocks.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA autoAssign unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $students = User::where('role', 'student')
            ->where('school_id', $exam->school_id)
            ->where('grade', $exam->class)
            ->orderBy('id')
            ->get()
            ->values();

        ExamAttempt::where('exam_id', $exam->id)->update(['monitor_block_id' => null]);
        ExamMonitorBlock::where('exam_id', $exam->id)->delete();

        $chunks = $students->chunk((int) $request->students_per_block);
        $assigneeIds = array_values($request->input('assignee_ids', []));

        foreach ($chunks as $index => $chunk) {
            $block = ExamMonitorBlock::create([
                'exam_id' => $exam->id,
                'name' => 'Block '.$this->alphabetLabel($index + 1),
                'assignee_type' => ! empty($assigneeIds) ? SuperAdmin::class : null,
                'assignee_id' => ! empty($assigneeIds) ? $assigneeIds[$index % count($assigneeIds)] : null,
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

    public function destroy(Request $request, $examId, ExamMonitorBlock $block)
    {
        $exam = Exam::findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        try {
            $result = $this->proctoring->superAdminDeleteMonitorBlock(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $exam->id,
                (int) $block->id,
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Monitoring block removed successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to remove monitoring block.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring SA destroy unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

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
            $label = chr(65 + ($position % 26)).$label;
            $position = intdiv($position, 26);
        }

        return $label;
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
