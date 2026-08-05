<?php

use Carbon\Carbon;
use Illuminate\Support\Collection;

if (! function_exists('admin_user')) {
    function admin_user(): object
    {
        $raw = session('admin_user', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return new class($raw)
        {
            /** @param  array<string, mixed>  $data */
            public function __construct(private array $data) {}

            public function __get(string $key): mixed
            {
                return $this->data[$key] ?? null;
            }

            public function __isset(string $key): bool
            {
                return isset($this->data[$key]);
            }

            public function canAccessSection(string $section): bool
            {
                // School admin / staff: allow all for pilot (sidebar permissions later via settings).
                return true;
            }
        };
    }
}

if (! function_exists('superadmin_user')) {
    function superadmin_user(): object
    {
        $raw = session('superadmin_user', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return new class($raw)
        {
            /** @param  array<string, mixed>  $data */
            public function __construct(private array $data) {}

            public function __get(string $key): mixed
            {
                return $this->data[$key] ?? null;
            }

            public function __isset(string $key): bool
            {
                return isset($this->data[$key]);
            }

            public function canAccessSection(string $section): bool
            {
                $role = (string) ($this->data['role'] ?? 'superadmin');
                // Main superadmin (and empty role) sees everything.
                if ($role === '' || $role === 'superadmin') {
                    return true;
                }

                $perms = $this->data['permissions'] ?? [];
                if (! is_array($perms)) {
                    return false;
                }

                return (bool) ($perms[$section] ?? false);
            }

            public function isMainSuperAdmin(): bool
            {
                $role = (string) ($this->data['role'] ?? 'superadmin');

                return $role === '' || $role === 'superadmin';
            }
        };
    }
}

if (! function_exists('student_user')) {
    function student_user(): object
    {
        $raw = session('student_user', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return (object) array_merge([
            'id' => null,
            'name' => 'Student',
            'email' => '',
            'photo' => null,
            'school_id' => null,
            'grade' => null,
        ], $raw);
    }
}

if (! function_exists('public_storage_url')) {
    function public_storage_url(?string $path): string
    {
        if ($path === null || $path === '') {
            return '';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('web_object')) {
    /**
     * @param  array<string, mixed>|null  $row
     */
    function web_object(?array $row): ?object
    {
        if ($row === null) {
            return null;
        }

        $object = json_decode(json_encode($row));
        foreach (['created_at', 'updated_at', 'submitted_at', 'started_at', 'start_at', 'end_at'] as $field) {
            if (isset($object->{$field}) && is_string($object->{$field})) {
                try {
                    $object->{$field} = Carbon::parse($object->{$field});
                } catch (\Throwable) {
                    // keep string
                }
            }
        }
        if (isset($object->schedule) && is_object($object->schedule)) {
            foreach (['start_at', 'end_at'] as $field) {
                if (isset($object->schedule->{$field}) && is_string($object->schedule->{$field})) {
                    try {
                        $object->schedule->{$field} = Carbon::parse($object->schedule->{$field});
                    } catch (\Throwable) {
                        // keep
                    }
                }
            }
        }
        if (isset($object->exam) && is_array($row['exam'] ?? null)) {
            $object->exam = web_object($row['exam']);
        }

        return $object;
    }
}

if (! function_exists('web_collect')) {
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    function web_collect(array $rows): Collection
    {
        return collect($rows)->map(fn ($row) => web_object(is_array($row) ? $row : (array) $row));
    }
}
