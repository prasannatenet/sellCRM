<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDataActivity extends Model
{
    protected $fillable = ['user_id', 'data_id', 'event_type', 'data_type', 'occurred_at', 'recipient_user_id', 'source_user_id'];

    protected static function booted(): void
    {
        static::created(function (self $activity): void {
            $user = $activity->user;
            if (! $user || $user->isSuperAdmin()) {
                return;
            }

            $user->activitySessions()
                ->whereNull('ended_at')
                ->whereDate('work_started_at', $activity->occurred_at->toDateString())
                ->latest('work_started_at')
                ->limit(1)
                ->update(['last_activity_at' => $activity->occurred_at]);
        });
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function data(): BelongsTo
    {
        return $this->belongsTo(Data::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }
}
