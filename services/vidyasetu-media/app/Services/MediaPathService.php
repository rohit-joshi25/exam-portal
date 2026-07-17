<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Str;

class MediaPathService
{
    public function buildKey(
        int $schoolId,
        string $purpose,
        string $filename,
        ?string $kind = null,
        ?int $ownerId = null,
    ): string {
        $folder = match ($purpose) {
            'violation_snapshot' => 'violation-snapshots',
            'student_photo' => 'photos',
            'elearning_pdf' => 'elearning',
            'bulk_import' => 'bulk-imports',
            default => Str::slug($purpose, '-'),
        };

        $base = 'admin/'.$this->schoolSlug($schoolId).'/'.$folder;

        if ($ownerId !== null) {
            $base .= '/'.$ownerId;
        }

        $safeName = Str::slug(pathinfo($filename, PATHINFO_FILENAME), '-');
        if ($safeName === '') {
            $safeName = 'file';
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.'.strtolower($extension) : '';
        $kindPart = $kind ? $kind.'_' : '';

        return sprintf(
            '%s/%s%s_%s%s',
            $base,
            $kindPart,
            now()->format('YmdHis'),
            Str::uuid()->toString(),
            $suffix
        );
    }

    private function schoolSlug(int $schoolId): string
    {
        $school = School::query()->find($schoolId);
        if ($school === null) {
            return (string) $schoolId;
        }

        $slug = Str::slug((string) $school->name);

        return $slug !== '' ? $slug : (string) $schoolId;
    }
}
