<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    protected $fillable = [
        'uuid',
        'school_id',
        'purpose',
        'kind',
        'owner_type',
        'owner_id',
        'storage_disk',
        'storage_key',
        'mime_type',
        'size_bytes',
        'status',
        'expires_at',
        'created_by_service',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset): void {
            if ($asset->uuid === null || $asset->uuid === '') {
                $asset->uuid = (string) Str::uuid();
            }
        });
    }
}
