<?php

namespace Tests\Feature;

use App\Models\Data;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_leader_can_view_active_members_of_teams_they_lead(): void
    {
        $leader = User::factory()->create([
            'name' => 'Team Leader',
            'role' => User::ROLE_TEAM_LEADER,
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
            'user_id' => $leader->id,
            'is_team_leader' => true,
            'is_active' => true,
        ]);
        $inactiveTeam = Team::create([
            'name' => 'Inactive Sales',
            'code' => 'INACTIVE',
            'leader_id' => $leader->id,
            'is_active' => false,
        ]);
        $inactiveTeamEmployee = User::factory()->create([
            'name' => 'Inactive Team Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $inactiveTeam->id,
            'user_id' => $inactiveTeamEmployee->id,
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'name' => 'North Team Member',
            'employee_id' => 'NORTH-001',
            'designation' => 'Sales Executive',
            'mobile' => '555-0101',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $inactiveEmployee = User::factory()->create([
            'name' => 'Inactive Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => false,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $inactiveEmployee->id,
            'is_active' => true,
        ]);
        $inactiveMembershipEmployee = User::factory()->create([
            'name' => 'Inactive Team Membership',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $inactiveMembershipEmployee->id,
            'is_active' => false,
        ]);
        $otherLeader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $otherTeam = Team::create([
            'name' => 'South Sales',
            'code' => 'SOUTH',
            'leader_id' => $otherLeader->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $otherLeader->id,
            'is_team_leader' => true,
            'is_active' => true,
        ]);
        $otherEmployee = User::factory()->create([
            'name' => 'South Team Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $otherEmployee->id,
            'is_active' => true,
        ]);

        $dashboard = $this->actingAs($leader)->get(route('dashboard'));

        $dashboard->assertOk()->assertSeeText('View my team');

        $response = $this->get(route('my-team.index'));

        $response->assertOk()
            ->assertSee(route('my-team.index'), false)
            ->assertSeeText('North Sales')
            ->assertSeeText('Team Leader')
            ->assertSeeText('North Team Member')
            ->assertSeeText('NORTH-001')
            ->assertSeeText('Sales Executive')
            ->assertSeeText('555-0101')
            ->assertDontSeeText('Inactive Member')
            ->assertDontSeeText('Inactive Team Membership')
            ->assertDontSeeText('Inactive Team Member')
            ->assertDontSeeText('South Sales')
            ->assertDontSeeText('South Team Member');
    }

    public function test_team_leader_dashboard_shows_their_allocated_data_and_links_to_the_data_page(): void
    {
        $leader = User::factory()->create([
            'name' => 'North Team Leader',
            'role' => User::ROLE_TEAM_LEADER,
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
            'user_id' => $leader->id,
            'is_team_leader' => true,
            'is_active' => true,
        ]);
        $member = User::factory()->create([
            'name' => 'North Team Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_active' => true,
        ]);
        Data::create([
            'owner_id' => $leader->id,
            'allocated_team_id' => $team->id,
            'data_month' => '2026-11-01',
            'business_name' => 'Head Assigned Factory',
        ]);
        Data::create([
            'owner_id' => $member->id,
            'data_month' => '2026-11-01',
            'business_name' => 'Team Member Factory',
        ]);

        $this->actingAs($leader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('My allocated data')
            ->assertSeeText('Head Assigned Factory')
            ->assertDontSeeText('Recent team records')
            ->assertDontSeeText('Team Member Factory')
            ->assertSee(route('data.index'), false);
    }

    public function test_my_team_page_is_hidden_when_the_leader_has_no_active_team_members(): void
    {
        $leader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'Empty Sales',
            'code' => 'EMPTY',
            'leader_id' => $leader->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $leader->id,
            'is_team_leader' => true,
            'is_active' => true,
        ]);

        $dashboard = $this->actingAs($leader)->get(route('dashboard'));

        $dashboard->assertOk()
            ->assertDontSeeText('View my team')
            ->assertDontSeeText('My Team');
        $this->get(route('my-team.index'))->assertNotFound();
    }

    public function test_super_admin_can_view_active_employees_without_an_active_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $activeTeam = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'leader_id' => $admin->id,
            'is_active' => true,
        ]);
        $assignedEmployee = User::factory()->create([
            'name' => 'Assigned Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $activeTeam->id,
            'user_id' => $assignedEmployee->id,
            'is_active' => true,
        ]);
        $unassignedEmployee = User::factory()->create([
            'name' => 'Unassigned Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Inactive Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => false,
        ]);
        $employeeWithInactiveMembership = User::factory()->create([
            'name' => 'Former Team Member',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $activeTeam->id,
            'user_id' => $employeeWithInactiveMembership->id,
            'is_active' => false,
        ]);

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $response = $this->get(route('my-team.index'));

        $dashboard->assertOk()->assertSee(route('my-team.index'), false);
        $response->assertOk()
            ->assertSeeText('Unassigned Employees')
            ->assertSeeText('Unassigned Employee')
            ->assertSeeText('Former Team Member')
            ->assertDontSeeText('Assigned Employee')
            ->assertDontSeeText('Inactive Employee');
        $this->assertDatabaseMissing('team_members', [
            'user_id' => $unassignedEmployee->id,
        ]);
    }

    public function test_super_admin_sidebar_hides_my_team_when_no_employees_are_unassigned(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'leader_id' => $admin->id,
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('my-team.index'), false);
    }

    public function test_regular_employee_cannot_view_my_team(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('my-team.index'))
            ->assertNotFound();
    }

    public function test_my_team_page_requires_authentication(): void
    {
        $this->get(route('my-team.index'))->assertRedirect(route('login'));
    }
}
