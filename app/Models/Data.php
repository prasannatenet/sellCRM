<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;

class Data extends Model
{
    protected $table = 'data';

    public const DATA_TYPE_COLORS = [
        'No Leads' => '#6c757d',
        'Qualified Leads' => '#198754',
        'Warm Leads' => '#fd7e14',
        'Cold Leads' => '#0d6efd',
        'Call Me Back' => '#6f42c1',
        'Qualified-Meeeting OK' => '#20c997',
        'Qualified -Transfer Now' => '#087990',
        'Unreliable Data' => '#dc3545',
    ];

    protected $fillable = [
        'owner_id',
        'allocated_team_id',
        'visibility_from',
        'visibility_until',
        'city_id',
        'industry_id',
        'data_month',
        'business_name',
        'contact_name',
        'phone_number',
        'phone_number_normalized',
        'business_number',
        'business_number_normalized',
        'website',
        'linkedin_url',
        'facebook',
        'instagram',
        'email',
        'data_type',
        'meeting_start_date',
        'meeting_due_date',
        'notes',
        'calling_date',
        'meeting_date',
        'meeting_start',
        'meeting_end',
    ];

    protected function casts(): array
    {
        return [
            'calling_date' => 'date',
            'meeting_date' => 'date',
            'meeting_start_date' => 'date',
            'meeting_due_date' => 'date',
            'data_month' => 'date',
            'visibility_from' => 'date',
            'visibility_until' => 'date',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query
            ->where(fn (Builder $query) => $query->whereNull('visibility_from')->orWhereDate('visibility_from', '<=', today()))
            ->where(fn (Builder $query) => $query->whereNull('visibility_until')->orWhereDate('visibility_until', '>=', today()));
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function allocatedTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'allocated_team_id');
    }

    public function callNotes(): HasMany
    {
        return $this->hasMany(DataCallNote::class)->latest();
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(DataCallLog::class)->latest('called_at');
    }
}
