<?php

namespace Tests\Feature;

use App\Models\Data;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocation_page_lists_data_with_its_current_employee_and_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $leader = User::factory()->create([
            'name' => 'Team Leader',
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $member = User::factory()->create([
            'name' => 'Team Member',
            'employee_id' => 'EMP-01',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $outsider = User::factory()->create([
            'name' => 'Other Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $formerMember = User::factory()->create([
            'name' => 'Former Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'leader_id' => $leader->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $formerMember->id,
            'is_active' => false,
        ]);
        $memberRecord = $this->createData('North Factory', $member, '2026-11');
        $secondMemberRecord = $this->createData('North Branch', $member, '2026-11');
        $leaderRecord = $this->createData('Leader Factory', $leader, '2026-11');
        $teamRecord = $this->createData('Team Factory', $leader, '2026-11', $team);
        $outsiderRecord = $this->createData('Other Factory', $outsider, '2026-11');
        $formerMemberRecord = $this->createData('Former Factory', $formerMember, '2026-11');
        $this->createData('Unassigned Factory', null, '2026-11');
        $this->createData('Not Yet Distributed', $admin, '2026-11');

        $this->actingAs($admin)
            ->get(route('data.distribution.allocations'))
            ->assertOk()
            ->assertSee('Team folders')
            ->assertSee('Employee folders')
            ->assertSee('1 record')
            ->assertSee('team_folder_id='.$team->id)
            ->assertSee('North Sales')
            ->assertSee('Team Member')
            ->assertSee('Team Leader')
            ->assertSee('Other Employee')
            ->assertDontSee('Unassigned Factory')
            ->assertDontSee('Not Yet Distributed');

        $this->get(route('data.distribution.allocations', ['team_id' => $team->id]))
            ->assertOk()
            ->assertSee('Team Member')
            ->assertSee('Team Leader')
            ->assertDontSee('Other Employee');

        $this->get(route('data.distribution.allocations', ['team_folder_id' => $team->id]))
            ->assertOk()
            ->assertSee('North Sales')
            ->assertSee($teamRecord->business_name)
            ->assertDontSee($memberRecord->business_name)
            ->assertDontSee($secondMemberRecord->business_name)
            ->assertDontSee($leaderRecord->business_name)
            ->assertDontSee($outsiderRecord->business_name)
            ->assertDontSee($formerMemberRecord->business_name);

        $this->get(route('data.distribution.allocations', ['employee_id' => $member->id]))
            ->assertOk()
            ->assertSee($memberRecord->business_name)
            ->assertSee($secondMemberRecord->business_name)
            ->assertSee('North Sales')
            ->assertDontSee($leaderRecord->business_name)
            ->assertDontSee($outsiderRecord->business_name);

        $this->get(route('data.distribution.allocations', ['employee_id' => $leader->id]))
            ->assertOk()
            ->assertSee($leaderRecord->business_name)
            ->assertSee('North Sales')
            ->assertDontSee($teamRecord->business_name)
            ->assertDontSee($memberRecord->business_name);
    }

    public function test_employee_only_sees_their_own_current_allocation(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'Employee Team',
            'code' => 'EMPLOYEE-TEAM',
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $membership->permissions()->attach([
            Permission::create([
                'name' => 'Data',
                'slug' => 'data',
                'group' => 'Sales',
            ])->id,
            Permission::create([
                'name' => 'Data Distribution',
                'slug' => 'distribution',
                'group' => 'Administration',
            ])->id,
        ]);
        $ownRecord = $this->createData('Owned Factory', $employee, '2026-11');
        $otherRecord = $this->createData('Other Factory', $otherEmployee, '2026-11');

        $this->actingAs($employee)
            ->get(route('data.distribution.allocations'))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertDontSee($otherRecord->business_name);

        $this->get(route('data.distribution.allocations', ['employee_id' => $employee->id]))
            ->assertOk()
            ->assertSee($ownRecord->business_name)
            ->assertDontSee($otherRecord->business_name);
    }

    private function createData(string $name, ?User $owner, string $month, ?Team $allocatedTeam = null): Data
    {
        return Data::create([
            'owner_id' => $owner?->id,
            'allocated_team_id' => $allocatedTeam?->id,
            'data_month' => $month.'-01',
            'business_name' => $name,
        ]);
    }
}
