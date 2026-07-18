<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolSetting extends Model
{
    public const ADMIN_SIDEBAR_PERMISSIONS_KEY = 'admin_sidebar_permissions';

    protected $fillable = [
        'school_id',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public static function getValue(int $schoolId, string $key, mixed $default = null): mixed
    {
        $row = static::query()
            ->where('school_id', $schoolId)
            ->where('key', $key)
            ->first();

        return $row?->value ?? $default;
    }

    public static function putValue(int $schoolId, string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['school_id' => $schoolId, 'key' => $key],
            ['value' => $value]
        );
    }
}
