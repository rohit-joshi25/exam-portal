<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\SuperAdmin;
use Illuminate\Support\Facades\DB;

class ExamMonitorAccess
{
    public static function canAdminAccessAttempt(Admin $admin, ExamAttempt $attempt): bool
    {
        $allowedAttemptIds = static::adminAttemptScope($admin, (int) $attempt->exam_id);

        return $allowedAttemptIds === null || in_array((int) $attempt->id, $allowedAttemptIds, true);
    }

    public static function canSuperAdminAccessAttempt(SuperAdmin $superAdmin, ExamAttempt $attempt): bool
    {
        $allowedAttemptIds = static::superAdminAttemptScope($superAdmin, (int) $attempt->exam_id);

        return $allowedAttemptIds === null || in_array((int) $attempt->id, $allowedAttemptIds, true);
    }

    /**
     * @return list<int>|null null = full school/exam access
     */
    public static function adminAttemptScope(Admin $admin, int $examId): ?array
    {
        $assignedBlockIds = static::assignedBlockIdsFor($admin, $examId);

        if ($assignedBlockIds !== []) {
            return ExamAttempt::query()
                ->where('exam_id', $examId)
                ->whereIn('user_id', static::assignedStudentIdsForBlockIds($assignedBlockIds))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            return [];
        }

        return null;
    }

    /**
     * @return list<int>|null
     */
    public static function superAdminAttemptScope(SuperAdmin $superAdmin, int $examId): ?array
    {
        if ($superAdmin->isMainSuperAdmin()) {
            return null;
        }

        $assignedBlockIds = static::assignedBlockIdsFor($superAdmin, $examId);

        if ($assignedBlockIds !== []) {
            return ExamAttempt::query()
                ->where('exam_id', $examId)
                ->whereIn('user_id', static::assignedStudentIdsForBlockIds($assignedBlockIds))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [];
    }

    /**
     * @return list<int>|null null = full school/exam access
     */
    public static function adminStudentScope(Admin $admin, int $examId): ?array
    {
        $assignedBlockIds = static::assignedBlockIdsFor($admin, $examId);

        if ($assignedBlockIds !== []) {
            return static::assignedStudentIdsForBlockIds($assignedBlockIds);
        }

        if (in_array($admin->role, [Admin::ROLE_INVIGILATOR, Admin::ROLE_STAFF], true)) {
            return [];
        }

        return null;
    }

    /**
     * @return list<int>|null
     */
    public static function superAdminStudentScope(SuperAdmin $superAdmin, int $examId): ?array
    {
        if ($superAdmin->isMainSuperAdmin()) {
            return null;
        }

        $assignedBlockIds = static::assignedBlockIdsFor($superAdmin, $examId);

        if ($assignedBlockIds !== []) {
            return static::assignedStudentIdsForBlockIds($assignedBlockIds);
        }

        return [];
    }

    /**
     * @return list<int>
     */
    protected static function assignedBlockIdsFor(object $user, int $examId): array
    {
        return ExamMonitorBlock::query()
            ->where('exam_id', $examId)
            ->assignedTo($user)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $assignedBlockIds
     * @return list<int>
     */
    protected static function assignedStudentIdsForBlockIds(array $assignedBlockIds): array
    {
        return DB::table('exam_monitor_block_student')
            ->whereIn('exam_monitor_block_id', $assignedBlockIds)
            ->pluck('user_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
}
