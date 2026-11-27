<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamMemberAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_page_lists_only_unassigned_active_employees(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);
        $otherTeam = Team::create([
            'name' => 'South Sales',
            'code' => 'SOUTH',
            'is_active' => true,
        ]);
        $unassignedEmployee = User::factory()->create([
            'name' => 'Unassigned Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $assignedEmployee = User::factory()->create([
            'name' => 'Assigned Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $deletedTeamEmployee = User::factory()->create([
            'name' => 'Deleted Team Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $assignedEmployee->id,
            'is_active' => true,
        ]);
        $deletedTeam = Team::create([
            'name' => 'Deleted Sales',
            'code' => 'DELETED',
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $deletedTeam->id,
            'user_id' => $deletedTeamEmployee->id,
            'is_active' => true,
        ]);
        $deletedTeam->delete();

        $response = $this->actingAs($admin)->get(route('admin.teams.show', $team));

        $response->assertOk();
        $response->assertSee('Available Employees');
        $response->assertDontSee('Add Team Member');
        $response->assertSee('Unassigned Employee');
        $response->assertSee('Deleted Team Employee');
        $response->assertDontSee('Assigned Employee');
    }

    public function test_super_admin_can_add_an_unassigned_employee_to_a_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.teams.members.assign', $team), [
            'employee_id' => $employee->id,
        ]);

        $response->assertRedirect(route('admin.teams.show', $team));
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_team_leader' => false,
            'is_active' => true,
        ]);
    }

    public function test_cannot_add_an_employee_already_assigned_to_another_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);
        $otherTeam = Team::create([
            'name' => 'South Sales',
            'code' => 'SOUTH',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.teams.show', $team))
            ->post(route('admin.teams.members.assign', $team), [
                'employee_id' => $employee->id,
            ]);

        $response->assertRedirect(route('admin.teams.show', $team));
        $response->assertSessionHasErrors('employee_id');
        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team->id,
            'user_id' => $employee->id,
        ]);
    }

    public function test_can_add_an_employee_whose_only_membership_is_in_a_deleted_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);
        $deletedTeam = Team::create([
            'name' => 'Deleted Sales',
            'code' => 'DELETED',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $deletedTeam->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $deletedTeam->delete();

        $response = $this->actingAs($admin)->post(route('admin.teams.members.assign', $team), [
            'employee_id' => $employee->id,
        ]);

        $response->assertRedirect(route('admin.teams.show', $team));
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
    }
}
