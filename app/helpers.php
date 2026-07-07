<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('public_storage_url')) {
    function public_storage_url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $disk = Storage::disk('public');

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

if (! function_exists('private_storage_disk')) {
    function private_storage_disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk('local');
    }
}
