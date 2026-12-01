<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_team_lists_only_active_employees_with_team_handling_designations(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $eligibleDesignation = Designation::create([
            'name' => 'Team Manager',
            'handles_team' => true,
            'is_active' => true,
        ]);
        $regularDesignation = Designation::create([
            'name' => 'Sales Employee',
            'handles_team' => false,
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Eligible Employee',
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $eligibleDesignation->id,
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Regular Employee',
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $regularDesignation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.teams.create'));

        $response->assertOk();
        $response->assertSee('Eligible Employee');
        $response->assertSee('Regular Employee');
        $response->assertSee('data-can-data="true"', false);
        $response->assertSee('data-can-data="false"', false);
        $response->assertSee('name="employee_ids[]"', false);
        $response->assertSee('name="leader_id"', false);
    }

    public function test_employee_attached_only_to_a_deleted_team_is_available_for_a_new_team(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $deletedTeam = Team::create([
            'name' => 'Old Sales',
            'code' => 'OLD',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'name' => 'Former Team Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $deletedTeam->members()->create([
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $deletedTeam->delete();

        $createResponse = $this->actingAs($admin)->get(route('admin.teams.create'));

        $createResponse->assertOk();
        $createResponse->assertSee('Former Team Employee');

        $storeResponse = $this->post(route('admin.teams.store'), [
            'name' => 'New Sales',
            'code' => 'NEW',
            'employee_ids' => [$employee->id],
        ]);

        $storeResponse->assertRedirect(route('admin.teams.index'));
        $this->assertDatabaseHas('team_members', [
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('teams', ['code' => 'NEW']);
    }

    public function test_super_admin_can_create_team_with_eligible_employee_as_team_leader(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Team Manager',
            'handles_team' => true,
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);
        $teamMember = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.teams.store'), [
            'name' => 'North Sales',
            'code' => 'NORTH',
            'employee_ids' => [$employee->id, $teamMember->id],
            'leader_id' => $employee->id,
        ]);

        $team = Team::where('code', 'NORTH')->firstOrFail();
        $response->assertRedirect(route('admin.teams.index'));
        $this->assertSame($employee->id, $team->leader_id);
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'role' => User::ROLE_TEAM_LEADER,
        ]);
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_team_leader' => true,
        ]);
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $teamMember->id,
            'is_team_leader' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $teamMember->id,
            'role' => User::ROLE_EMPLOYEE,
        ]);
    }

    public function test_team_creation_rejects_employee_whose_designation_cannot_handle_teams(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Employee',
            'handles_team' => false,
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.teams.create'))
            ->post(route('admin.teams.store'), [
                'name' => 'North Sales',
                'code' => 'NORTH',
                'employee_ids' => [$employee->id],
                'leader_id' => $employee->id,
            ]);

        $response->assertRedirect(route('admin.teams.create'));
        $response->assertSessionHasErrors('leader_id');
        $this->assertDatabaseMissing('teams', ['code' => 'NORTH']);
        $this->assertDatabaseMissing('team_members', ['user_id' => $employee->id]);
    }

    public function test_team_leader_must_be_one_of_the_selected_employees(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Team Manager',
            'handles_team' => true,
            'is_active' => true,
        ]);
        $selectedEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);
        $unselectedEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.teams.create'))
            ->post(route('admin.teams.store'), [
                'name' => 'North Sales',
                'code' => 'NORTH',
                'employee_ids' => [$selectedEmployee->id],
                'leader_id' => $unselectedEmployee->id,
            ]);

        $response->assertRedirect(route('admin.teams.create'));
        $response->assertSessionHasErrors('leader_id');
        $this->assertDatabaseMissing('teams', ['code' => 'NORTH']);
    }
}
