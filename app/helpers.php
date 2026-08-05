<?php

use App\Models\School;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('public_storage_url')) {
    function public_storage_url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $disk = Storage::disk('public');
        $path = resolve_public_storage_path($path);

        if (config('filesystems.disks.public.driver') === 's3') {
            if (! $disk->exists($path)) {
                return public_storage_legacy_url($path);
            }

            try {
                return $disk->temporaryUrl($path, now()->addDays(7));
            } catch (\Throwable) {
                return $disk->url($path);
            }
        }

        if (file_exists(public_path('storage/'.$path))) {
            return asset('storage/'.$path);
        }

        if (file_exists(storage_path('app/public/'.$path))) {
            return asset('storage/'.$path);
        }

        return $disk->url($path);
    }
}

if (! function_exists('public_storage_legacy_url')) {
    function public_storage_legacy_url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (file_exists(public_path('storage/'.$path)) || file_exists(storage_path('app/public/'.$path))) {
            return asset('storage/'.$path);
        }

        return null;
    }
}

if (! function_exists('public_storage_path')) {
    /**
     * Resolve a readable local path for PDF/image rendering (downloads from S3 when needed).
     */
    function public_storage_path(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $disk = Storage::disk('public');
        $path = resolve_public_storage_path($path);

        if ($disk->exists($path)) {
            if (config('filesystems.disks.public.driver') === 's3') {
                $tmp = tempnam(sys_get_temp_dir(), 'oems_');

                if ($tmp === false) {
                    return null;
                }

                file_put_contents($tmp, $disk->get($path));

                return $tmp;
            }

            if (file_exists(public_path('storage/'.$path))) {
                return public_path('storage/'.$path);
            }

            if (file_exists(storage_path('app/public/'.$path))) {
                return storage_path('app/public/'.$path);
            }
        }

        return public_storage_legacy_url($path) ? storage_path('app/public/'.$path) : null;
    }
}

if (! function_exists('school_storage_slug')) {
    /**
     * URL-safe school folder segment for S3 paths (from schools.name).
     */
    function school_storage_slug(int $schoolId): string
    {
        $school = School::query()->find($schoolId);
        if ($school === null) {
            return (string) $schoolId;
        }

        $slug = Str::slug((string) $school->name);

        return $slug !== '' ? $slug : (string) $schoolId;
    }
}

if (! function_exists('resolve_public_storage_path')) {
    /**
     * Resolve stored path, including legacy admin/{schoolId}/ → admin/{school-slug}/.
     */
    function resolve_public_storage_path(string $path): string
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            return $path;
        }

        if (preg_match('#^admin/(\d+)/(.*)$#', $path, $matches)) {
            $slugPath = 'admin/'.school_storage_slug((int) $matches[1]).'/'.$matches[2];
            if ($disk->exists($slugPath)) {
                return $slugPath;
            }
        }

        return $path;
    }
}

if (! function_exists('admin_storage_path')) {
    /**
     * Institution-scoped path: admin/{school-slug}/{folder}
     */
    function admin_storage_path(int $schoolId, string $folder): string
    {
        return 'admin/'.school_storage_slug($schoolId).'/'.trim($folder, '/');
    }
}

if (! function_exists('superadmin_storage_path')) {
    /**
     * Platform-level path: superadmin/{folder}
     */
    function superadmin_storage_path(string $folder): string
    {
        return 'superadmin/'.trim($folder, '/');
    }
}

if (! function_exists('media_purpose_from_admin_folder')) {
    function media_purpose_from_admin_folder(string $folder): string
    {
        return match (trim($folder, '/')) {
            'students/photos' => 'student_photo',
            'logos' => 'school_logo',
            'staff-photos' => 'staff_photo',
            'elearning/pdfs' => 'elearning_pdf',
            'elearning/videos' => 'elearning_video',
            'notification-ringtones' => 'notification_sound',
            'students/notification-ringtones' => 'student_notification_sound',
            'violation-snapshots' => 'violation_snapshot',
            'bulk-imports' => 'bulk_import',
            default => \Illuminate\Support\Str::slug(str_replace(['/', '\\'], '-', $folder), '_'),
        };
    }
}

if (! function_exists('store_admin_upload')) {
    function store_admin_upload(
        \Illuminate\Http\UploadedFile $file,
        int $schoolId,
        string $folder,
        string $disk = 'public',
    ): string {
        $purpose = media_purpose_for_folder($folder);
        if ($purpose !== null) {
            try {
                $result = app(\App\Services\Media\MediaServiceClient::class)->upload($file, [
                    'school_id' => $schoolId,
                    'purpose' => $purpose,
                    'created_by_service' => 'frontend',
                ]);
                $key = is_array($result) ? (string) ($result['body']['storage_key'] ?? '') : '';
                if ($key !== '') {
                    return $key;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Media upload fallback to local disk', [
                    'folder' => $folder,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $file->store(admin_storage_path($schoolId, $folder), $disk);
    }
}

if (! function_exists('store_admin_upload_or_fail')) {
    /**
     * School logo / school-owned uploads: media-service required (no local disk fallback).
     */
    function store_admin_upload_or_fail(
        \Illuminate\Http\UploadedFile $file,
        int $schoolId,
        string $folder,
    ): string {
        $media = app(\App\Services\Media\MediaServiceClient::class);
        if (! $media->isEnabled()) {
            throw new \App\Exceptions\MediaServiceException('Media service is disabled.');
        }

        try {
            $result = $media->storeUpload($file, [
                'school_id' => $schoolId,
                'purpose' => media_purpose_from_admin_folder($folder),
            ], 'oems-main');
        } catch (\App\Exceptions\MediaServiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \App\Exceptions\MediaServiceException('Media service is unavailable.');
        }

        if (($result['status'] ?? 0) !== 201 || empty($result['body']['storage_key'])) {
            throw new \App\Exceptions\MediaServiceException(
                (string) ($result['body']['message'] ?? 'Media service rejected the upload.')
            );
        }

        return (string) $result['body']['storage_key'];
    }
}

if (! function_exists('store_superadmin_upload')) {
    function store_superadmin_upload(
        \Illuminate\Http\UploadedFile $file,
        string $folder,
        string $disk = 'public',
    ): string {
        $purpose = media_purpose_for_folder($folder, platform: true);
        if ($purpose !== null) {
            try {
                $result = app(\App\Services\Media\MediaServiceClient::class)->upload($file, [
                    'purpose' => $purpose,
                    'created_by_service' => 'frontend',
                ]);
                $key = is_array($result) ? (string) ($result['body']['storage_key'] ?? '') : '';
                if ($key !== '') {
                    return $key;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Media upload fallback to local disk', [
                    'folder' => $folder,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $file->store(superadmin_storage_path($folder), $disk);
    }
}

if (! function_exists('media_purpose_for_folder')) {
    function media_purpose_for_folder(string $folder, bool $platform = false): ?string
    {
        $folder = trim($folder, '/');

        return match (true) {
            $folder === 'students/photos' => 'student_photo',
            $folder === 'staff-photos' => 'staff_photo',
            $folder === 'logos' => 'school_logo',
            $folder === 'elearning/pdfs' => 'elearning_pdf',
            $folder === 'elearning/videos' => 'elearning_video',
            $folder === 'notification-ringtones' && $platform => 'platform_notification_sound',
            $folder === 'notification-ringtones' => 'notification_sound',
            $folder === 'students/notification-ringtones' => 'student_notification_sound',
            $folder === 'system' && $platform => 'platform_system',
            default => null,
        };
    }
}

if (! function_exists('private_storage_disk')) {
    function private_storage_disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk('local');
    }
}

if (! function_exists('exam_from_micro_row')) {
    /**
     * Rebuild an Exam model from exam-engine JSON (already-decoded arrays need re-encoding for casts).
     *
     * @param  array<string, mixed>  $row
     */
    function exam_from_micro_row(array $row): \App\Models\Exam
    {
        $schedule = $row['schedule'] ?? null;
        $school = $row['school'] ?? null;
        unset($row['schedule'], $row['school']);

        foreach (['selected_questions', 'question_sets', 'rules', 'notification_settings'] as $jsonField) {
            if (array_key_exists($jsonField, $row) && is_array($row[$jsonField])) {
                $row[$jsonField] = json_encode($row[$jsonField]);
            }
        }

        $exam = (new \App\Models\Exam)->newFromBuilder($row);

        if (is_array($schedule)) {
            $exam->setRelation('schedule', (new \App\Models\ExamSchedule)->newFromBuilder($schedule));
        }

        if (is_array($school)) {
            $exam->setRelation('school', (new \App\Models\School)->newFromBuilder($school));
        }

        return $exam;
    }
}
