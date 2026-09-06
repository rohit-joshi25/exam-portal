<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\ExamRegistration;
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

    private function ensureInstitutionAdmin()
    {
        if (auth('admin')->user()->role !== Admin::ROLE_SCHOOL_ADMIN) {
            abort(403, 'Only Institution Admin can manage monitoring blocks.');
        }
    }

    public function index($examId)
    {
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::with([
            'monitorBlocks' => fn ($q) => $q->where('assignee_type', Admin::class),
            'monitorBlocks.assignee',
            'monitorBlocks.attempts.user',
            'monitorBlocks.students',
            'attempts.user',
            'attempts.monitorBlock',
        ])->where('school_id', $admin->school_id)->findOrFail($examId);

        $rosterStudents = $this->studentsForBlocks($exam);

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

        $poolIds = collect($exam->monitor_pool_admin_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $poolMonitors = $poolIds === []
            ? $assignableMonitors->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_INVIGILATOR, Admin::ROLE_SUB_ADMIN])->values()
            : $assignableMonitors->whereIn('id', $poolIds)->values();

        return view('admin.exams.monitor-blocks', compact(
            'exam',
            'assignableMonitors',
            'poolMonitors',
            'poolIds',
            'rosterStudents',
            'attemptsByUser',
        ));
    }

    public function updatePool(Request $request, $examId)
    {
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $validated = $request->validate([
            'monitor_pool_admin_ids' => ['nullable', 'array'],
            'monitor_pool_admin_ids.*' => [
                'integer',
                Rule::exists('admins', 'id')->where(fn ($query) => $query
                    ->where('school_id', $admin->school_id)
                    ->whereIn('role', [
                        Admin::ROLE_STAFF,
                        Admin::ROLE_INVIGILATOR,
                        Admin::ROLE_SUB_ADMIN,
                        Admin::ROLE_SCHOOL_ADMIN,
                    ])),
            ],
        ]);

        $ids = collect($validated['monitor_pool_admin_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $exam->update(['monitor_pool_admin_ids' => $ids]);

        return back()->with('success', $ids === []
            ? 'Monitoring staff pool cleared.'
            : count($ids).' staff selected for monitoring this exam.');
    }

    public function store(Request $request, $examId)
    {
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
                function ($attribute, $value, $fail) use ($exam) {
                    $this->assertAssigneeInMonitorPool($exam, $value, $fail);
                },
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

        $payload = [
            'name' => $request->name,
            'assignee_id' => $request->assignee_id,
            'attempt_ids' => $request->input('attempt_ids', []),
            'student_ids' => $request->input('student_ids', []),
        ];

        try {
            $result = $this->proctoring->adminCreateMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                $payload,
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Monitoring block created successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to create monitoring block.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring monitor-block store unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        return $this->storeLocally($request, $exam);
    }

    public function update(Request $request, $examId, ExamMonitorBlock $block)
    {
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'assignee_id' => [
                'nullable',
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
                function ($attribute, $value, $fail) use ($exam) {
                    $this->assertAssigneeInMonitorPool($exam, $value, $fail);
                },
            ],
        ]);

        try {
            $result = $this->proctoring->adminUpdateMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            Log::warning('Proctoring monitor-block update unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $block->update([
            'name' => $request->name,
            'assignee_type' => Admin::class,
            'assignee_id' => $request->assignee_id,
        ]);

        return back()->with('success', 'Monitoring block updated successfully.');
    }

    public function moveAttempt(Request $request, $examId, ExamAttempt $attempt)
    {
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($attempt->exam_id === $exam->id, 404);

        $request->validate([
            'monitor_block_id' => [
                'nullable',
                Rule::exists('exam_monitor_blocks', 'id')->where(fn ($query) => $query->where('exam_id', $exam->id)),
            ],
        ]);

        try {
            $result = $this->proctoring->adminMoveAttemptMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            Log::warning('Proctoring moveAttempt unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $attempt->update([
            'monitor_block_id' => $request->monitor_block_id,
        ]);

        return back()->with('success', 'Student moved successfully.');
    }

    public function moveStudent(Request $request, $examId, User $student)
    {
        $this->ensureInstitutionAdmin();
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

        try {
            $result = $this->proctoring->adminMoveStudentMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            Log::warning('Proctoring moveStudent unavailable; falling back to local', ['message' => $e->getMessage()]);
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
        $this->ensureInstitutionAdmin();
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

        $payload = $request->only(['student_ids', 'monitor_block_id']);
        $redirect = $this->tryProctoring(
            $request,
            fn (string $token, string $refresh) => $this->proctoring->adminBulkMoveStudentsMonitorBlock($token, $refresh, (int) $examId, $payload),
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
            $result = $this->proctoring->adminBulkMoveStudentsMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            Log::warning('Proctoring bulkMoveStudents unavailable; falling back to local', ['message' => $e->getMessage()]);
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
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $request->validate([
            'students_per_block' => ['required', 'integer', 'min:1', 'max:100'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => [
                Rule::exists('admins', 'id')->where(fn ($query) => $query->where('school_id', $admin->school_id)),
            ],
        ]);

        $poolIds = collect($exam->monitor_pool_admin_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($poolIds === []) {
            return back()->with('error', 'Select at least one staff in the Monitoring staff pool before auto-assign.');
        }

        $assigneeIds = $this->resolveMonitorAssigneeIds($exam, $admin, $request->input('assignee_ids', []));
        if ($assigneeIds === []) {
            return back()->with('error', 'Select at least one staff in the Monitoring staff pool before auto-assign.');
        }

        try {
            $result = $this->proctoring->adminAutoAssignMonitorBlocks(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $exam->id,
                [
                    'students_per_block' => (int) $request->students_per_block,
                    'assignee_ids' => $assigneeIds,
                ],
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);
            if ($status >= 200 && $status < 300) {
                return back()->with('success', $result['body']['message'] ?? 'Students auto-assigned into monitoring blocks successfully.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Unable to auto-assign blocks.');
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring autoAssign unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        $students = $this->studentsForBlocks($exam);

        ExamAttempt::where('exam_id', $exam->id)->update(['monitor_block_id' => null]);
        ExamMonitorBlock::where('exam_id', $exam->id)->where('assignee_type', Admin::class)->delete();

        $chunks = $students->chunk((int) $request->students_per_block);

        foreach ($chunks as $index => $chunk) {
            $block = ExamMonitorBlock::create([
                'exam_id' => $exam->id,
                'name' => 'Block '.$this->alphabetLabel($index + 1),
                'assignee_type' => Admin::class,
                'assignee_id' => $assigneeIds[$index % count($assigneeIds)],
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
        $this->ensureInstitutionAdmin();
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        abort_unless($block->exam_id === $exam->id, 404);

        try {
            $result = $this->proctoring->adminDeleteMonitorBlock(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            Log::warning('Proctoring destroy unavailable; falling back to local', ['message' => $e->getMessage()]);
        }

        ExamAttempt::where('monitor_block_id', $block->id)->update(['monitor_block_id' => null]);
        $block->students()->detach();
        $block->delete();

        return back()->with('success', 'Monitoring block removed successfully.');
    }

    private function storeLocally(Request $request, Exam $exam)
    {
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

    private function studentsForBlocks(Exam $exam)
    {
        if ($exam->isOlympiad()) {
            $ids = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereIn('payment_status', [
                    ExamRegistration::PAYMENT_PAID,
                    ExamRegistration::PAYMENT_ADMIN_PAID,
                ])
                ->whereNotNull('user_id')
                ->pluck('user_id');
        } else {
            $ids = User::query()
                ->where('role', 'student')
                ->where('school_id', $exam->school_id)
                ->where('grade', $exam->class)
                ->pluck('id');
        }

        $ids = $ids->merge(
            ExamAttempt::query()->where('exam_id', $exam->id)->pluck('user_id')
        )->unique()->filter()->values();

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get()
            ->values();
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

    private function assertAssigneeInMonitorPool(Exam $exam, mixed $value, callable $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $pool = collect($exam->monitor_pool_admin_ids ?? [])->map(fn ($id) => (int) $id)->all();
        if ($pool !== [] && ! in_array((int) $value, $pool, true)) {
            $fail('Assignee must be in the monitoring staff pool for this exam.');
        }
    }

    /**
     * Prefer request assignee_ids (intersected with pool when set), else saved pool, else staff/invigilators.
     *
     * @param  list<int|string>  $requested
     * @return list<int>
     */
    private function resolveMonitorAssigneeIds(Exam $exam, Admin $admin, array $requested): array
    {
        $pool = collect($exam->monitor_pool_admin_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $requestedIds = collect($requested)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($pool !== []) {
            if ($requestedIds === []) {
                return $pool;
            }

            return array_values(array_intersect($requestedIds, $pool));
        }

        if ($requestedIds !== []) {
            return $requestedIds;
        }

        return Admin::where('school_id', $admin->school_id)
            ->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_INVIGILATOR])
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
