<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProctorMonitorSession extends Model
{
    protected $fillable = [
        'school_id',
        'exam_id',
        'attempt_id',
        'admin_id',
        'super_admin_id',
        'viewer_role',
        'started_at',
        'last_heartbeat_at',
        'ended_at',
        'duration_seconds',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function touchHeartbeat(): void
    {
        $now = now();
        $this->last_heartbeat_at = $now;
        $this->duration_seconds = max(0, $this->started_at->diffInSeconds($now));
        $this->save();
    }

    public function end(): void
    {
        if ($this->ended_at) {
            return;
        }

        $now = now();
        $this->ended_at = $now;
        $this->last_heartbeat_at = $now;
        $this->duration_seconds = max(0, $this->started_at->diffInSeconds($now));
        $this->save();
    }
}
