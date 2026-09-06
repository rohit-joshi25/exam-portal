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

        $path = trim($path);

        // Media-service asset reference stored by store_admin_upload / store_superadmin_upload.
        if (str_starts_with($path, 'media:')) {
            $assetId = substr($path, strlen('media:'));
            if ($assetId === '') {
                return null;
            }

            try {
                $result = app(\App\Services\Media\MediaServiceClient::class)
                    ->internalDownloadUrl($assetId);

                $url = is_array($result)
                    ? ($result['body']['download_url'] ?? $result['body']['url'] ?? null)
                    : null;

                if (is_string($url) && $url !== '') {
                    return $url;
                }

                // Fallback: user JWT download-url (when internal route not deployed yet).
                $token = session('admin_auth_token')
                    ?? session('superadmin_auth_token')
                    ?? session('student_auth_token');
                $refresh = session('admin_refresh_token')
                    ?? session('superadmin_refresh_token')
                    ?? session('student_refresh_token');

                if ($token) {
                    $jwtResult = app(\App\Services\Media\MediaServiceClient::class)
                        ->downloadUrl($token, $refresh, $assetId);
                    $url = $jwtResult['body']['download_url']
                        ?? $jwtResult['body']['url']
                        ?? null;
                    if (is_string($url) && $url !== '') {
                        return $url;
                    }
                }

                return null;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('public_storage_url media resolve failed', [
                    'asset_id' => $assetId,
                    'message' => $e->getMessage(),
                ]);

                return null;
            }
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        // Legacy rows store the S3 storage_key (not media:{uuid}). Resolve via media-service.
        if (! str_starts_with($path, 'media:') && ! preg_match('#^https?://#i', $path)) {
            try {
                $assetId = \Illuminate\Support\Facades\DB::table('media_assets')
                    ->where('storage_key', $path)
                    ->value('uuid');

                if (is_string($assetId) && $assetId !== '') {
                    return public_storage_url('media:'.$assetId);
                }
            } catch (\Throwable) {
                // media_assets table may be unavailable in some envs
            }
        }

        try {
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
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('public_storage_url disk resolve failed', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);
        }

        if (file_exists(public_path('storage/'.$path))) {
            return asset('storage/'.$path);
        }

        if (file_exists(storage_path('app/public/'.$path))) {
            return asset('storage/'.$path);
        }

        // Do not call Storage::disk('public')->url() on local — Flysystem may try to
        // mkdir public/storage as www-data and 500 in Docker (public/ owned by root).
        return asset('storage/'.$path);
    }
}

if (! function_exists('public_storage_data_uri')) {
    /**
     * Embed a stored image for DomPDF (remote HTTP imgs often stay blank in mail PDFs).
     */
    function public_storage_data_uri(?string $path, int $maxBytes = 2_000_000): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $url = public_storage_url($path);
        if (! is_string($url) || $url === '') {
            return null;
        }

        try {
            $localCandidates = [];
            $rel = resolve_public_storage_path(trim($path));
            $localCandidates[] = public_path('storage/'.$rel);
            $localCandidates[] = storage_path('app/public/'.$rel);

            $binary = null;
            $mime = null;
            foreach ($localCandidates as $file) {
                if (is_string($file) && is_file($file) && filesize($file) > 0 && filesize($file) <= $maxBytes) {
                    $binary = file_get_contents($file);
                    $mime = mime_content_type($file) ?: null;
                    break;
                }
            }

            if ($binary === null || $binary === '') {
                $response = \Illuminate\Support\Facades\Http::timeout(15)
                    ->withHeaders(['Accept' => 'image/*,*/*'])
                    ->get($url);
                if (! $response->successful()) {
                    return null;
                }
                $binary = $response->body();
                if ($binary === '' || strlen($binary) > $maxBytes) {
                    return null;
                }
                $mime = $response->header('Content-Type');
            }

            $mime = strtolower(trim(explode(';', (string) $mime)[0]));
            if (! in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'], true)) {
                $mime = 'image/jpeg';
            }
            if ($mime === 'image/jpg') {
                $mime = 'image/jpeg';
            }

            return 'data:'.$mime.';base64,'.base64_encode($binary);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('public_storage_data_uri failed', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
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
        try {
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
        } catch (\Throwable) {
            // Local Docker images often cannot mkdir public/storage as www-data.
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
                $assetId = is_array($result) ? (string) ($result['body']['asset_id'] ?? '') : '';
                if ($assetId !== '') {
                    return 'media:'.$assetId;
                }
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
                $assetId = is_array($result) ? (string) ($result['body']['asset_id'] ?? '') : '';
                if ($assetId !== '') {
                    return 'media:'.$assetId;
                }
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
            $folder === 'questions' => 'question_image',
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

        foreach (['selected_questions', 'question_sets', 'paper_sections', 'rules', 'notification_settings'] as $jsonField) {
            if (array_key_exists($jsonField, $row) && is_array($row[$jsonField])) {
                $row[$jsonField] = json_encode($row[$jsonField]);
            }
        }

        $exam = (new \App\Models\Exam)->newFromBuilder($row);

        if (is_array($schedule)) {
            $tz = config('app.timezone', 'Asia/Kolkata');
            foreach (['start_at', 'end_at'] as $field) {
                if (! empty($schedule[$field])) {
                    // API JSON is typically UTC (…Z). Persist as app-local wall time so
                    // Eloquent datetime casts + Blade format() match dashboard Eloquent path.
                    $schedule[$field] = \Carbon\Carbon::parse($schedule[$field])
                        ->timezone($tz)
                        ->format('Y-m-d H:i:s');
                }
            }
            $exam->setRelation('schedule', (new \App\Models\ExamSchedule)->newFromBuilder($schedule));
        }

        if (is_array($school)) {
            $exam->setRelation('school', (new \App\Models\School)->newFromBuilder($school));
        }

        return $exam;
    }
}

if (! function_exists('youtube_embed_url')) {
    function youtube_embed_url(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $url = trim($url);
        if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            $url = 'https://'.$url;
        }

        if (! preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $matches)) {
            return null;
        }

        return 'https://www.youtube.com/embed/'.$matches[1];
    }
}

if (! function_exists('term')) {
    /**
     * User-facing tenant terminology (default: institution).
     *
     * @param  'entity'|'entity_capitalized'|'entity_plural'|'entity_plural_capitalized'|'admin_role'|'admin_panel'  $key
     */
    function term(string $key): string
    {
        return (string) config("terminology.{$key}", $key);
    }
}
