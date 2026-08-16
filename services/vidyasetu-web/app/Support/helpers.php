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
                return $this->canAccessSidebarSection($section);
            }

            public function canAccessSidebarSection(string $section): bool
            {
                // School admin / staff: allow all for pilot (sidebar permissions later via settings).
                return true;
            }

            public function canManageStaffRequests(): bool
            {
                $role = (string) ($this->data['role'] ?? 'school_admin');

                return in_array($role, ['school_admin', 'admin', ''], true)
                    || (bool) ($this->data['can_manage_staff'] ?? false);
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
            'school_name' => null,
            'school' => null,
            'grade' => null,
            'admission_number' => null,
            'phone_number' => null,
            'aadhar_number' => null,
            'address' => null,
            'status' => null,
            'created_at' => null,
        ], $raw)) ?? (object) $raw;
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
    /**
     * Format a Carbon/DateTime/string for Blade without calling ->format on null.
     */
    function web_date(mixed $value, string $format = 'Y-m-d H:i', string $fallback = ''): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance(\DateTimeImmutable::createFromInterface($value))->format($format);
            }

            return Carbon::parse((string) $value)->format($format);
        } catch (\Throwable) {
            return $fallback !== '' ? $fallback : (string) $value;
        }
    }
}

if (! function_exists('web_diff')) {
    function web_diff(mixed $value, string $fallback = ''): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance(\DateTimeImmutable::createFromInterface($value))->diffForHumans();
            }

            return Carbon::parse((string) $value)->diffForHumans();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('web_count')) {
    function web_count(mixed $value): int
    {
        if ($value === null) {
            return 0;
        }
        if (is_countable($value)) {
            return count($value);
        }
        if (is_numeric($value)) {
            return (int) $value;
        }

        return 0;
    }
}

if (! function_exists('web_between')) {
    function web_between(mixed $start, mixed $end, mixed $now = null): bool
    {
        try {
            $nowCarbon = $now instanceof \DateTimeInterface
                ? Carbon::instance(\DateTimeImmutable::createFromInterface($now))
                : ($now ? Carbon::parse((string) $now) : Carbon::now());
            $startCarbon = $start instanceof \DateTimeInterface
                ? Carbon::instance(\DateTimeImmutable::createFromInterface($start))
                : Carbon::parse((string) $start);
            $endCarbon = $end instanceof \DateTimeInterface
                ? Carbon::instance(\DateTimeImmutable::createFromInterface($end))
                : Carbon::parse((string) $end);

            return $nowCarbon->betweenIncluded($startCarbon, $endCarbon);
        } catch (\Throwable) {
            return false;
        }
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
            'schools' => 'Schools',
            'admins' => 'Admins',
            'staff_requests' => 'Staff Requests',
            'sub_superadmins' => 'Sub Super Admins',
            'students' => 'Students',
            'exams' => 'Exams',
            'reports' => 'Reports',
            'contracts' => 'Contracts',
            'settings' => 'Settings',
            'security' => 'Security',
            'notifications' => 'Notifications',
        ];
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

        return new class($row)
        {
            /** @param  array<string, mixed>  $data */
            public function __construct(private array $data)
            {
                foreach (['email', 'mobile', 'aadhaar_number', 'aadhaar_name'] as $pii) {
                    if (isset($this->data[$pii]) && web_is_encrypted_payload($this->data[$pii])) {
                        $this->data[$pii] = null;
                    }
                }

                foreach (['created_at', 'updated_at', 'submitted_at', 'started_at', 'start_at', 'end_at', 'occurred_at', 'starts_at', 'ends_at', 'registration_opens_at', 'registration_closes_at', 'aadhaar_dob'] as $field) {
                    if (isset($this->data[$field]) && is_string($this->data[$field]) && $this->data[$field] !== '') {
                        try {
                            $this->data[$field] = Carbon::parse($this->data[$field]);
                        } catch (\Throwable) {
                            // keep string
                        }
                    }
                }

                if (isset($this->data['schedule']) && is_array($this->data['schedule'])) {
                    $this->data['schedule'] = web_object($this->data['schedule']);
                }
                if (isset($this->data['exam']) && is_array($this->data['exam'])) {
                    $this->data['exam'] = web_object($this->data['exam']);
                }
                if (isset($this->data['school']) && is_array($this->data['school'])) {
                    $this->data['school'] = web_object($this->data['school']);
                }
                if (isset($this->data['user']) && is_array($this->data['user'])) {
                    $this->data['user'] = web_object($this->data['user']);
                }
                if (isset($this->data['violations']) && is_array($this->data['violations'])) {
                    $this->data['violations'] = web_collect($this->data['violations']);
                }
            }

            public function __get(string $key): mixed
            {
                return $this->data[$key] ?? null;
            }

            public function __isset(string $key): bool
            {
                return isset($this->data[$key]);
            }

            public function __call(string $name, array $arguments): mixed
            {
                return match ($name) {
                    'hasQuestionsConfigured' => (int) ($this->data['questions_count'] ?? $this->data['question_count'] ?? 0) > 0
                        || ! empty($this->data['has_questions']),
                    'isOlympiad' => ($this->data['exam_mode'] ?? '') === 'olympiad'
                        || ($this->data['type'] ?? '') === 'olympiad',
                    'relationLoaded' => isset($this->data[$arguments[0] ?? '']) && $this->data[$arguments[0] ?? ''] !== null,
                    'typeLabel' => match ((string) ($this->data['type'] ?? '')) {
                        'mcq' => 'Multiple Choice (MCQ)',
                        'true_false' => 'True / False',
                        'subjective' => 'Subjective (Descriptive)',
                        'summary' => 'Comprehension / Passage',
                        default => ucfirst((string) ($this->data['type'] ?? 'Question')),
                    },
                    'languageLabel' => match ((string) ($this->data['language'] ?? '')) {
                        'en' => 'English',
                        'hi' => 'Hindi',
                        'bilingual' => 'English + Hindi',
                        default => ucfirst((string) ($this->data['language'] ?? 'Unknown')),
                    },
                    'violationCaseRef' => (function () {
                        $id = (int) ($this->data['id'] ?? 0);
                        $started = $this->data['started_at'] ?? $this->data['created_at'] ?? $this->data['updated_at'] ?? now();
                        try {
                            $date = $started instanceof Carbon ? $started->format('Ymd') : Carbon::parse((string) $started)->format('Ymd');
                        } catch (\Throwable) {
                            $date = now()->format('Ymd');
                        }

                        return sprintf('VRC-%s-%06d', $date, $id);
                    })(),
                    default => null,
                };
            }
        };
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

if (! function_exists('web_is_encrypted_payload')) {
    function web_is_encrypted_payload(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        $candidates = [$value];
        $decoded = base64_decode($value, true);
        if (is_string($decoded) && $decoded !== '') {
            $candidates[] = $decoded;
        }

        foreach ($candidates as $candidate) {
            if (! str_starts_with(ltrim($candidate), '{')) {
                continue;
            }
            $json = json_decode($candidate, true);
            if (is_array($json) && isset($json['iv'], $json['value'], $json['mac'])) {
                return true;
            }
        }

        return false;
    }
}
