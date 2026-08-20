<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\ExamRegistration;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamMonitorBlockService
{
    /**
     * @return array{exam:Exam,assignee_type:class-string}
     */
    public function resolveExamForAdmin(Admin $admin, int $examId): array
    {
        if ($admin->role !== Admin::ROLE_SCHOOL_ADMIN) {
            abort(403, 'Only School Admin can manage monitoring blocks.');
        }

        $exam = Exam::query()
            ->where('school_id', $admin->school_id)
            ->findOrFail($examId);

        return ['exam' => $exam, 'assignee_type' => Admin::class];
    }

    /**
     * @return array{exam:Exam,assignee_type:class-string}
     */
    public function resolveExamForSuperAdmin(int $examId): array
    {
        $exam = Exam::query()->findOrFail($examId);

        return ['exam' => $exam, 'assignee_type' => SuperAdmin::class];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Exam $exam, string $assigneeType, array $data): ExamMonitorBlock
    {
        $this->assertAssignee($exam, $assigneeType, $data['assignee_id'] ?? null);

        $block = ExamMonitorBlock::query()->create([
            'exam_id' => $exam->id,
            'name' => $data['name'],
            'assignee_type' => $assigneeType,
            'assignee_id' => $data['assignee_id'] ?? null,
        ]);

        $studentIds = $this->normalizeIds($data['student_ids'] ?? []);
        if ($studentIds !== []) {
            $this->assertStudentsBelongToExam($exam, $studentIds);
            $this->clearStudentBlockLinks($exam->id, $studentIds);
            $block->students()->syncWithoutDetaching($studentIds);
            ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->whereIn('user_id', $studentIds)
                ->update(['monitor_block_id' => $block->id]);
        }

        $attemptIds = $this->normalizeIds($data['attempt_ids'] ?? []);
        if ($attemptIds !== []) {
            $this->assertAttemptsBelongToExam($exam, $attemptIds);
            ExamAttempt::query()
                ->whereIn('id', $attemptIds)
                ->where('exam_id', $exam->id)
                ->update(['monitor_block_id' => $block->id]);
        }

        return $block->fresh(['students']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Exam $exam, ExamMonitorBlock $block, string $assigneeType, array $data): ExamMonitorBlock
    {
        abort_unless((int) $block->exam_id === (int) $exam->id, 404);
        $this->assertAssignee($exam, $assigneeType, $data['assignee_id'] ?? null);

        $block->update([
            'name' => $data['name'],
            'assignee_type' => $assigneeType,
            'assignee_id' => $data['assignee_id'] ?? null,
        ]);

        return $block->fresh(['students']);
    }

    public function destroy(Exam $exam, ExamMonitorBlock $block): void
    {
        abort_unless((int) $block->exam_id === (int) $exam->id, 404);

        ExamAttempt::query()
            ->where('monitor_block_id', $block->id)
            ->update(['monitor_block_id' => null]);
        $block->students()->detach();
        $block->delete();
    }

    public function moveAttempt(Exam $exam, ExamAttempt $attempt, ?int $monitorBlockId): void
    {
        abort_unless((int) $attempt->exam_id === (int) $exam->id, 404);
        $this->assertBlockOptional($exam, $monitorBlockId);

        $attempt->update(['monitor_block_id' => $monitorBlockId]);
    }

    public function moveStudent(Exam $exam, User $student, ?int $monitorBlockId): void
    {
        $this->assertStudentsBelongToExam($exam, [(int) $student->id]);
        $this->assertBlockOptional($exam, $monitorBlockId);

        $this->clearStudentBlockLinks($exam->id, [(int) $student->id]);

        if ($monitorBlockId !== null) {
            $block = ExamMonitorBlock::query()->where('exam_id', $exam->id)->findOrFail($monitorBlockId);
            $block->students()->syncWithoutDetaching([(int) $student->id]);
        }

        ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->update(['monitor_block_id' => $monitorBlockId]);
    }

    /**
     * @param  list<int>  $studentIds
     */
    public function bulkMoveStudents(Exam $exam, array $studentIds, ?int $monitorBlockId): int
    {
        $studentIds = $this->normalizeIds($studentIds);
        $this->assertStudentsBelongToExam($exam, $studentIds);
        $this->assertBlockOptional($exam, $monitorBlockId);

        $this->clearStudentBlockLinks($exam->id, $studentIds);

        if ($monitorBlockId !== null) {
            $block = ExamMonitorBlock::query()->where('exam_id', $exam->id)->findOrFail($monitorBlockId);
            $block->students()->syncWithoutDetaching($studentIds);
        }

        ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->whereIn('user_id', $studentIds)
            ->update(['monitor_block_id' => $monitorBlockId]);

        return count($studentIds);
    }

    /**
     * @param  list<int>  $assigneeIds
     * @return list<ExamMonitorBlock>
     */
    public function autoAssign(Exam $exam, string $assigneeType, int $studentsPerBlock, array $assigneeIds = []): array
    {
        foreach ($assigneeIds as $assigneeId) {
            $this->assertAssignee($exam, $assigneeType, (int) $assigneeId);
        }

        if ($assigneeIds === [] && $assigneeType === Admin::class) {
            $assigneeIds = Admin::query()
                ->where('school_id', $exam->school_id)
                ->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_INVIGILATOR])
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $students = $this->studentsForBlocks($exam);

        ExamAttempt::query()->where('exam_id', $exam->id)->update(['monitor_block_id' => null]);

        $deleteQuery = ExamMonitorBlock::query()->where('exam_id', $exam->id);
        if ($assigneeType === Admin::class) {
            $deleteQuery->where('assignee_type', Admin::class);
        }
        $deleteQuery->delete();

        $chunks = $students->chunk($studentsPerBlock);
        $assigneeIds = array_values($assigneeIds);
        $created = [];

        foreach ($chunks as $index => $chunk) {
            $hasAssignees = $assigneeIds !== [];
            $block = ExamMonitorBlock::query()->create([
                'exam_id' => $exam->id,
                'name' => 'Block '.$this->alphabetLabel($index + 1),
                'assignee_type' => $assigneeType === Admin::class
                    ? Admin::class
                    : ($hasAssignees ? SuperAdmin::class : null),
                'assignee_id' => $hasAssignees ? $assigneeIds[$index % count($assigneeIds)] : null,
            ]);

            $studentIds = $chunk->pluck('id')->map(fn ($id) => (int) $id)->all();
            $block->students()->syncWithoutDetaching($studentIds);
            ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->whereIn('user_id', $studentIds)
                ->update(['monitor_block_id' => $block->id]);

            $created[] = $block->fresh(['students']);
        }

        return $created;
    }

    /**
     * Full monitor-blocks page payload for admin/superadmin UI.
     *
     * @return array<string, mixed>
     */
    public function pageData(Exam $exam, string $assigneeType): array
    {
        $blocks = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', $assigneeType)
            ->with(['assignee', 'students', 'attempts.user'])
            ->orderBy('id')
            ->get();

        $rosterStudents = User::query()
            ->where('role', 'student')
            ->where('school_id', $exam->school_id)
            ->where('grade', $exam->class)
            ->orderBy('name')
            ->get(['id', 'name', 'admission_number', 'photo', 'grade', 'school_id']);

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->get(['id', 'user_id', 'status', 'monitor_block_id', 'started_at']);

        if ($assigneeType === Admin::class) {
            $assignableMonitors = Admin::query()
                ->where('school_id', $exam->school_id)
                ->whereIn('role', [
                    Admin::ROLE_SCHOOL_ADMIN,
                    Admin::ROLE_SUB_ADMIN,
                    Admin::ROLE_INVIGILATOR,
                    Admin::ROLE_STAFF,
                ])
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'email']);
        } else {
            $assignableMonitors = SuperAdmin::query()
                ->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'email']);
        }

        return [
            'exam' => [
                'id' => (int) $exam->id,
                'title' => (string) $exam->title,
                'class' => $exam->class,
                'subject' => $exam->subject,
                'school_id' => (int) $exam->school_id,
                'status' => $exam->status ?? null,
            ],
            'blocks' => $blocks->map(fn (ExamMonitorBlock $block) => $this->serializeBlockDetailed($block))->values()->all(),
            'roster_students' => $rosterStudents->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'admission_number' => $u->admission_number,
                'photo' => $u->photo,
                'grade' => $u->grade,
            ])->values()->all(),
            'attempts' => $attempts->map(fn (ExamAttempt $a) => [
                'id' => (int) $a->id,
                'user_id' => (int) $a->user_id,
                'status' => (string) $a->status,
                'monitor_block_id' => $a->monitor_block_id !== null ? (int) $a->monitor_block_id : null,
                'started_at' => $a->started_at?->toIso8601String(),
            ])->values()->all(),
            'assignable_monitors' => $assignableMonitors->map(fn ($m) => [
                'id' => (int) $m->id,
                'name' => (string) $m->name,
                'role' => (string) $m->role,
                'email' => $m->email ?? null,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeBlock(ExamMonitorBlock $block): array
    {
        return [
            'id' => (int) $block->id,
            'exam_id' => (int) $block->exam_id,
            'name' => (string) $block->name,
            'assignee_type' => $block->assignee_type,
            'assignee_id' => $block->assignee_id !== null ? (int) $block->assignee_id : null,
            'student_ids' => $block->relationLoaded('students')
                ? $block->students->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                : [],
        ];
    }

    private function studentsForBlocks(Exam $exam): Collection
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
            ->orderBy('id')
            ->get()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeBlockDetailed(ExamMonitorBlock $block): array
    {
        $base = $this->serializeBlock($block);
        $assignee = $block->relationLoaded('assignee') ? $block->assignee : null;

        $base['assignee'] = $assignee ? [
            'id' => (int) $assignee->id,
            'name' => (string) ($assignee->name ?? ''),
            'role' => (string) ($assignee->role ?? ''),
            'email' => $assignee->email ?? null,
        ] : null;

        $base['students'] = $block->relationLoaded('students')
            ? $block->students->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'admission_number' => $u->admission_number,
            ])->values()->all()
            : [];

        return $base;
    }

    private function assertAssignee(Exam $exam, string $assigneeType, mixed $assigneeId): void
    {
        if ($assigneeId === null || $assigneeId === '') {
            return;
        }

        $assigneeId = (int) $assigneeId;

        if ($assigneeType === Admin::class) {
            $ok = Admin::query()
                ->where('school_id', $exam->school_id)
                ->whereKey($assigneeId)
                ->exists();
        } else {
            $ok = SuperAdmin::query()
                ->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
                ->whereKey($assigneeId)
                ->exists();
        }

        if (! $ok) {
            throw ValidationException::withMessages([
                'assignee_id' => ['The selected assignee is invalid.'],
            ]);
        }
    }

    private function assertBlockOptional(Exam $exam, ?int $monitorBlockId): void
    {
        if ($monitorBlockId === null) {
            return;
        }

        $ok = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->whereKey($monitorBlockId)
            ->exists();

        if (! $ok) {
            throw ValidationException::withMessages([
                'monitor_block_id' => ['The selected monitor block is invalid.'],
            ]);
        }
    }

    /**
     * @param  list<int>  $studentIds
     */
    private function assertStudentsBelongToExam(Exam $exam, array $studentIds): void
    {
        if ($studentIds === []) {
            return;
        }

        $count = User::query()
            ->where('role', 'student')
            ->where('school_id', $exam->school_id)
            ->where('grade', $exam->class)
            ->whereIn('id', $studentIds)
            ->count();

        if ($count !== count($studentIds)) {
            throw ValidationException::withMessages([
                'student_ids' => ['One or more students are invalid for this exam.'],
            ]);
        }
    }

    /**
     * @param  list<int>  $attemptIds
     */
    private function assertAttemptsBelongToExam(Exam $exam, array $attemptIds): void
    {
        $count = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->whereIn('id', $attemptIds)
            ->count();

        if ($count !== count($attemptIds)) {
            throw ValidationException::withMessages([
                'attempt_ids' => ['One or more attempts are invalid for this exam.'],
            ]);
        }
    }

    /**
     * @param  list<int>  $studentIds
     */
    private function clearStudentBlockLinks(int $examId, array $studentIds): void
    {
        DB::table('exam_monitor_block_student')
            ->join('exam_monitor_blocks', 'exam_monitor_blocks.id', '=', 'exam_monitor_block_student.exam_monitor_block_id')
            ->where('exam_monitor_blocks.exam_id', $examId)
            ->whereIn('exam_monitor_block_student.user_id', $studentIds)
            ->delete();
    }

    /**
     * @param  mixed  $ids
     * @return list<int>
     */
    private function normalizeIds(mixed $ids): array
    {
        return collect(is_array($ids) ? $ids : [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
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
}
