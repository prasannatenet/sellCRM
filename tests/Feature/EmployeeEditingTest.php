<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_edit_form_has_no_team_dropdown(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Executive',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.employees.edit', $employee));

        $response->assertOk();
        $response->assertDontSee('name="team_id"', false);
    }

    public function test_updating_employee_keeps_their_existing_team_assignment(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Executive',
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'employee_id' => 'EMP-101',
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_team_leader' => false,
            'is_active' => true,
        ]);
        $permission = Permission::create([
            'name' => 'Leads',
            'slug' => 'leads',
            'group' => 'CRM',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => 'Updated Employee',
            'employee_id' => 'EMP-101',
            'mobile' => '9876543210',
            'email' => $employee->email,
            'designation_id' => $designation->id,
            'permission_ids' => [$permission->id],
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Updated Employee',
        ]);
        $this->assertDatabaseHas('team_members', [
            'id' => $membership->id,
            'team_id' => $team->id,
            'user_id' => $employee->id,
        ]);
        $this->assertDatabaseHas('team_member_permissions', [
            'team_member_id' => $membership->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_updating_unassigned_employee_does_not_require_or_create_team_membership(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Executive',
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'employee_id' => 'EMP-102',
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.employees.update', $employee), [
            'name' => 'Updated Unassigned Employee',
            'employee_id' => 'EMP-102',
            'mobile' => '9876543211',
            'email' => $employee->email,
            'designation_id' => $designation->id,
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Updated Unassigned Employee',
        ]);
        $this->assertDatabaseMissing('team_members', ['user_id' => $employee->id]);
    }
}
