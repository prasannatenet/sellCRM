<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeActivitySession extends Model
{
    protected $fillable = [
        'user_id', 'work_started_at', 'ended_at', 'last_heartbeat_at', 'last_activity_at',
        'work_state', 'engagement_state', 'is_visible', 'active_seconds', 'break_seconds',
        'idle_seconds', 'hidden_seconds', 'tab_switch_count',
    ];

    protected function casts(): array
    {
        return [
            'work_started_at' => 'datetime',
            'ended_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'is_visible' => 'boolean',
            'active_seconds' => 'integer',
            'break_seconds' => 'integer',
            'idle_seconds' => 'integer',
            'hidden_seconds' => 'integer',
            'tab_switch_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
