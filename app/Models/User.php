<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'employee_id', 'mobile', 'address', 'designation', 'designation_id', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | CRM Roles
    |--------------------------------------------------------------------------
    */

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_TEAM_LEADER = 'team_leader';

    public const ROLE_EMPLOYEE = 'employee';

    /*
    |--------------------------------------------------------------------------
    | Role Helpers
    |--------------------------------------------------------------------------
    */

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function isTeamLeader(): bool
    {
        return $this->hasRole(self::ROLE_TEAM_LEADER);
    }

    public function isEmployee(): bool
    {
        return $this->hasRole(self::ROLE_EMPLOYEE);
    }

    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot(['is_team_leader', 'is_active'])
            ->withTimestamps();
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activitySessions(): HasMany
    {
        return $this->hasMany(EmployeeActivitySession::class);
    }

    public function scopeUnassignedEmployees(Builder $query): Builder
    {
        return $query
            ->where('role', self::ROLE_EMPLOYEE)
            ->where('is_active', true)
            ->whereDoesntHave('teamMemberships', fn (Builder $membershipQuery) => $membershipQuery
                ->where('is_active', true)
                ->whereHas('team', fn (Builder $teamQuery) => $teamQuery->where('is_active', true)));
    }

    public function ledTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'leader_id');
    }

    public function ledTeamsWithActiveMembers(): HasMany
    {
        return $this->ledTeams()
            ->where('is_active', true)
            ->whereHas('members', function (Builder $query): void {
                $query
                    ->where('is_active', true)
                    ->where('user_id', '<>', $this->getKey())
                    ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', true));
            });
    }

    public function designationRecord(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $permissionSlugs = $permission === 'data' ? ['data', 'leads'] : [$permission];
        $designation = $this->designationRecord;
        if ($designation?->permissions_configured) {
            return $designation->permissions()
                ->whereIn('slug', $permissionSlugs)
                ->exists();
        }

        if ($permission === 'data' && $this->isTeamLeader()) {
            return true;
        }

        if ($permission === 'distribution' && $this->isTeamLeader()) {
            return $this->ledTeams()
                ->where('is_active', true)
                ->whereHas('members', fn (Builder $memberQuery) => $memberQuery
                    ->where('is_active', true)
                    ->whereHas('user', fn (Builder $userQuery) => $userQuery
                        ->where('role', self::ROLE_EMPLOYEE)
                        ->where('is_active', true)))
                ->exists();
        }

        return $this->teamMemberships()
            ->where('is_active', true)
            ->whereHas('permissions', fn ($query) => $query->whereIn('slug', $permissionSlugs))
            ->exists();
    }

    public function canShareLeads(): bool
    {
        return $this->hasPermission('lead_sharing');
    }
}
