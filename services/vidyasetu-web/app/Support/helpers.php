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

            public function canAccessSidebarSection(string $section): bool
            {
                return $this->canAccessSection($section);
            }

            public function canManageStaffRequests(): bool
            {
                $role = (string) ($this->data['role'] ?? 'school_admin');

                return $role === '' || $role === 'school_admin';
            }

            public function hasRole(string $role): bool
            {
                return (string) ($this->data['role'] ?? '') === $role;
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

        return web_object(array_merge([
            'id' => null,
            'name' => 'Student',
            'email' => '',
            'photo' => null,
            'school_id' => null,
            'grade' => null,
        ], $raw)) ?? web_object([]);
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

if (! function_exists('web_date')) {
    function web_date(mixed $value, string $format = 'M d, Y', string $fallback = '—'): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            $carbon = $value instanceof Carbon ? $value : Carbon::parse((string) $value);

            return $carbon->format($format);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('web_diff')) {
    function web_diff(mixed $value, string $fallback = '—'): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            $carbon = $value instanceof Carbon ? $value : Carbon::parse((string) $value);

            return $carbon->diffForHumans();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('web_between')) {
    function web_between(mixed $start, mixed $end, mixed $now = null): bool
    {
        if ($start === null || $start === '' || $end === null || $end === '') {
            return false;
        }

        try {
            $nowCarbon = $now instanceof Carbon ? $now : ($now !== null && $now !== '' ? Carbon::parse((string) $now) : now());
            $startCarbon = $start instanceof Carbon ? $start : Carbon::parse((string) $start);
            $endCarbon = $end instanceof Carbon ? $end : Carbon::parse((string) $end);

            return $nowCarbon->between($startCarbon, $endCarbon);
        } catch (\Throwable) {
            return false;
        }
    }
}

if (! function_exists('web_count')) {
    function web_count(mixed $value): int
    {
        if ($value instanceof \Countable) {
            return count($value);
        }
        if (is_numeric($value)) {
            return (int) $value;
        }

        return 0;
    }
}

if (! function_exists('web_collect_or_empty')) {
    function web_collect_or_empty(mixed $value): Collection
    {
        if ($value instanceof Collection) {
            return $value;
        }
        if (is_array($value)) {
            return array_is_list($value) ? web_collect($value) : collect([$value])->map(fn ($row) => web_object(is_array($row) ? $row : (array) $row));
        }
        if (is_object($value) && isset($value->data) && is_array($value->data)) {
            return web_collect($value->data);
        }

        return collect();
    }
}

if (! function_exists('web_cast_dates')) {
    function web_cast_dates(object $object): void
    {
        $fields = [
            'created_at', 'updated_at', 'submitted_at', 'started_at', 'start_at', 'end_at',
            'starts_at', 'ends_at', 'occurred_at', 'expires_at', 'aadhaar_dob', 'last_activity_at',
            'published_at', 'closed_at', 'approved_at', 'rejected_at',
        ];

        $attributes = method_exists($object, 'getAttributes')
            ? $object->getAttributes()
            : get_object_vars($object);

        foreach ($fields as $field) {
            if (! array_key_exists($field, $attributes) || $attributes[$field] === null || $attributes[$field] === '') {
                continue;
            }
            $value = $attributes[$field];
            if ($value instanceof Carbon) {
                continue;
            }
            if (is_string($value) || is_numeric($value)) {
                try {
                    $object->{$field} = Carbon::parse((string) $value);
                } catch (\Throwable) {
                    // keep original
                }
            }
        }

        foreach ($attributes as $value) {
            if ($value instanceof Collection) {
                $value->each(function ($item) {
                    if (is_object($item)) {
                        web_cast_dates($item);
                    }
                });
            } elseif (is_object($value) && ! ($value instanceof Carbon)) {
                web_cast_dates($value);
            }
        }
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

        $object = new class implements \ArrayAccess
        {
            /** @var array<string, mixed> */
            private array $attributes = [];

            public function __get(string $key): mixed
            {
                return $this->attributes[$key] ?? null;
            }

            public function __set(string $key, mixed $value): void
            {
                $this->attributes[$key] = $value;
            }

            public function __isset(string $key): bool
            {
                return array_key_exists($key, $this->attributes) && $this->attributes[$key] !== null;
            }

            public function __unset(string $key): void
            {
                unset($this->attributes[$key]);
            }

            public function offsetExists(mixed $offset): bool
            {
                return array_key_exists((string) $offset, $this->attributes);
            }

            public function offsetGet(mixed $offset): mixed
            {
                return $this->attributes[(string) $offset] ?? null;
            }

            public function offsetSet(mixed $offset, mixed $value): void
            {
                $this->attributes[(string) $offset] = $value;
            }

            public function offsetUnset(mixed $offset): void
            {
                unset($this->attributes[(string) $offset]);
            }

            /** @return array<string, mixed> */
            public function getAttributes(): array
            {
                return $this->attributes;
            }

            public function __call(string $name, array $arguments): mixed
            {
                if ($name === 'isOlympiad') {
                    return ($this->attributes['exam_mode'] ?? null) === 'olympiad'
                        || (bool) ($this->attributes['registration_enabled'] ?? false)
                        || (bool) ($this->attributes['is_olympiad'] ?? false);
                }

                if ($name === 'registrationUrl') {
                    if (! empty($this->attributes['registration_url'])) {
                        return $this->attributes['registration_url'];
                    }
                    $token = $this->attributes['registration_token'] ?? null;

                    return $token ? route('olympiad.register', $token) : null;
                }

                if ($name === 'activeSetCodes') {
                    if (! ($this->attributes['use_question_sets'] ?? false)) {
                        return [];
                    }
                    if (is_array($this->attributes['active_set_codes'] ?? null)) {
                        return $this->attributes['active_set_codes'];
                    }
                    $count = max(1, min(6, (int) ($this->attributes['question_set_count'] ?: 1)));

                    return array_slice(range('A', 'F'), 0, $count);
                }

                if ($name === 'hasQuestionsConfigured') {
                    if (array_key_exists('has_questions_configured', $this->attributes)) {
                        return (bool) $this->attributes['has_questions_configured'];
                    }
                    if (array_key_exists('questions_configured', $this->attributes)) {
                        return (bool) $this->attributes['questions_configured'];
                    }
                    if (($this->attributes['questions_count'] ?? null) !== null) {
                        return (int) $this->attributes['questions_count'] > 0;
                    }
                    $questions = $this->attributes['questions'] ?? null;
                    if ($questions instanceof Collection) {
                        return $questions->isNotEmpty();
                    }
                    $sets = $this->attributes['question_sets'] ?? null;

                    return is_array($sets) && $sets !== [];
                }

                if ($name === 'isExpired') {
                    $schedule = $this->attributes['schedule'] ?? null;
                    $end = is_object($schedule)
                        ? ($schedule->end_at ?? null)
                        : (is_array($schedule) ? ($schedule['end_at'] ?? null) : null);
                    if ($end === null || $end === '') {
                        return false;
                    }
                    try {
                        $endAt = $end instanceof Carbon ? $end : Carbon::parse((string) $end);

                        return now()->greaterThanOrEqualTo($endAt);
                    } catch (\Throwable) {
                        return false;
                    }
                }

                return null;
            }
        };

        foreach ($row as $key => $value) {
            if (is_array($value)) {
                if ($value === []) {
                    $object->{$key} = collect();
                } elseif (array_is_list($value)) {
                    $object->{$key} = collect($value)->map(function ($item) {
                        if (is_array($item)) {
                            return array_is_list($item) ? collect($item) : web_object($item);
                        }

                        return $item;
                    });
                } else {
                    // Model-like assoc → object; flat maps (permissions/settings) stay arrays.
                    $relationKeys = [
                        'school', 'user', 'requester', 'schedule', 'assignee', 'monitorBlock',
                        'monitor_block', 'targetUser', 'attempt', 'exam', 'student', 'admin',
                    ];
                    $looksLikeModel = in_array($key, $relationKeys, true)
                        || array_key_exists('id', $value)
                        || array_key_exists('created_at', $value)
                        || array_key_exists('start_at', $value)
                        || array_key_exists('starts_at', $value)
                        || array_key_exists('email', $value);

                    $object->{$key} = $looksLikeModel ? web_object($value) : $value;
                }
            } else {
                $object->{$key} = $value;
            }
        }

        // Common relation defaults so blades can call ->count() safely.
        foreach (['attempts', 'questions', 'monitorBlocks', 'monitor_blocks', 'students', 'blocks'] as $relation) {
            if (! isset($object->{$relation})) {
                $object->{$relation} = collect();
            } elseif ($object->{$relation} instanceof Collection) {
                continue;
            } elseif (is_array($object->{$relation})) {
                $object->{$relation} = web_collect_or_empty($object->{$relation});
            } elseif (is_numeric($object->{$relation})) {
                // BFF sometimes sends count as the relation key (e.g. attempts: 12).
                $object->{$relation.'_count'} = (int) $object->{$relation};
                $object->{$relation} = collect();
            }
        }

        // Camel-case alias used by some blades.
        if (isset($object->monitor_blocks) && ! array_key_exists('monitorBlocks', $row)) {
            $object->monitorBlocks = $object->monitor_blocks instanceof Collection
                ? $object->monitor_blocks
                : web_collect_or_empty($object->monitor_blocks);
        }

        web_cast_dates($object);

        return $object;
    }
}

if (! function_exists('web_collect')) {
    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $rows
     */
    function web_collect(array $rows): Collection
    {
        if ($rows !== [] && ! array_is_list($rows)) {
            return collect([web_object($rows)]);
        }

        return collect($rows)->map(fn ($row) => web_object(is_array($row) ? $row : (array) $row));
    }
}

if (! function_exists('superadmin_sidebar_sections')) {
    /**
     * @return array<string, string>
     */
    function superadmin_sidebar_sections(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'schools' => 'School Management',
            'admins' => 'Admin & Staff',
            'sub_superadmins' => 'Sub Super Admins',
            'roles_permissions' => 'Roles & Permissions',
            'students' => 'Student Control',
            'exams' => 'Exam Control',
            'live_monitoring' => 'Live Monitoring',
            'reports' => 'Reports & Analytics',
            'logs' => 'Logs & Security',
            'settings' => 'System Configuration',
        ];
    }
}
