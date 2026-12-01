<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignationHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_only_the_admin_designation_for_the_super_admin(): void
    {
        $this->seed();

        $this->assertDatabaseCount('designations', 1);
        $this->assertDatabaseHas('designations', [
            'name' => 'Head(Sales and marketing)',
            'code' => 'HSM',
            'parent_id' => null,
            'is_active' => true,
            'handles_team' => true,
        ]);

        $admin = User::where('email', 'admin@crm.local')->firstOrFail();
        $designation = Designation::where('name', 'Head(Sales and marketing)')->firstOrFail();

        $this->assertSame($designation->id, $admin->designation_id);
        $this->assertSame($designation->name, $admin->designation);
    }

    public function test_super_admin_can_create_a_team_handling_designation_with_a_parent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $parent = Designation::create(['name' => 'Sales Manager', 'code' => 'SM', 'sort_order' => 10, 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.designations.store'), [
            'name' => 'BDE',
            'code' => 'BDE',
            'parent_id' => $parent->id,
            'handles_team' => '1',
            'description' => 'Business Development Executive',
        ]);

        $response->assertRedirect(route('admin.designations.index'));
        $this->assertDatabaseHas('designations', [
            'name' => 'BDE',
            'code' => 'BDE',
            'parent_id' => $parent->id,
            'sort_order' => 10,
            'handles_team' => true,
        ]);
    }

    public function test_super_admin_can_assign_exact_tab_permissions_to_a_designation(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@crm.local')->firstOrFail();
        $dataPermission = Permission::where('slug', 'data')->firstOrFail();
        $dashboardPermission = Permission::where('slug', 'dashboard')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('admin.designations.index'))
            ->assertOk()
            ->assertSee('name="permission_ids[]"', false)
            ->assertSee('Select all')
            ->assertSee('Clear all');

        foreach ([
            'Dashboard',
            'Data',
            'Follow-ups',
            'Calls',
            'Teams',
            'Employees',
            'Data Imports',
            'Data Distribution',
            'Reports',
            'Live Activity',
            'Notifications',
            'Settings',
            'Audit Logs',
        ] as $permissionName) {
            $response->assertSeeText($permissionName);
        }

        $this->post(route('admin.designations.store'), [
            'name' => 'Regional Lead',
            'code' => 'RL',
            'permission_ids' => [$dataPermission->id],
        ])->assertRedirect(route('admin.designations.index'));

        $designation = Designation::where('code', 'RL')->firstOrFail();
        $this->assertDatabaseHas('designations', [
            'id' => $designation->id,
            'permissions_configured' => true,
        ]);
        $this->assertDatabaseHas('designation_permissions', [
            'designation_id' => $designation->id,
            'permission_id' => $dataPermission->id,
        ]);
        $this->assertDatabaseMissing('designation_permissions', [
            'designation_id' => $designation->id,
            'permission_id' => $dashboardPermission->id,
        ]);
    }

    public function test_designation_data_permission_accepts_the_legacy_leads_slug(): void
    {
        $leadsPermission = Permission::create(['name' => 'Leads', 'slug' => 'leads', 'group' => 'CRM']);
        Permission::create(['name' => 'Lead Imports', 'slug' => 'imports', 'group' => 'Administration']);
        Permission::create(['name' => 'Lead Distribution', 'slug' => 'distribution', 'group' => 'Administration']);
        $designation = Designation::create([
            'name' => 'Data Specialist',
            'permissions_configured' => true,
            'is_active' => true,
        ]);
        $designation->permissions()->sync([$leadsPermission->id]);
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.designations.index'))
            ->assertOk()
            ->assertSeeText('Data')
            ->assertSeeText('Data Imports')
            ->assertSeeText('Data Distribution')
            ->assertDontSeeText('Leads')
            ->assertDontSeeText('Lead Imports')
            ->assertDontSeeText('Lead Distribution');

        $this->actingAs($employee)
            ->get(route('data.index'))
            ->assertOk();
    }

    public function test_configured_designation_permissions_override_team_permissions_and_limit_dashboard_access(): void
    {
        $dataPermission = Permission::create(['name' => 'Data', 'slug' => 'data', 'group' => 'CRM']);
        $dashboardPermission = Permission::create(['name' => 'Dashboard', 'slug' => 'dashboard', 'group' => 'Core']);
        $designation = Designation::create([
            'name' => 'Data Specialist',
            'permissions_configured' => true,
            'is_active' => true,
        ]);
        $designation->permissions()->sync([$dataPermission->id]);
        $team = Team::create(['name' => 'North Sales', 'code' => 'NORTH', 'is_active' => true]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $membership->permissions()->sync([$dashboardPermission->id]);

        $this->actingAs($employee)
            ->get(route('data.index'))
            ->assertOk();

        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_updating_a_designation_replaces_its_permissions_exactly(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $dataPermission = Permission::create(['name' => 'Data', 'slug' => 'data', 'group' => 'CRM']);
        $dashboardPermission = Permission::create(['name' => 'Dashboard', 'slug' => 'dashboard', 'group' => 'Core']);
        $designation = Designation::create([
            'name' => 'Sales Specialist',
            'code' => 'SS',
            'is_active' => true,
        ]);
        $designation->permissions()->sync([$dashboardPermission->id]);

        $this->actingAs($admin)
            ->put(route('admin.designations.update', $designation), [
                'name' => 'Sales Specialist',
                'code' => 'SS',
                'parent_id' => null,
                'permission_ids' => [$dataPermission->id],
            ])
            ->assertRedirect(route('admin.designations.index'));

        $this->assertDatabaseHas('designations', [
            'id' => $designation->id,
            'permissions_configured' => true,
        ]);
        $this->assertDatabaseHas('designation_permissions', [
            'designation_id' => $designation->id,
            'permission_id' => $dataPermission->id,
        ]);
        $this->assertDatabaseMissing('designation_permissions', [
            'designation_id' => $designation->id,
            'permission_id' => $dashboardPermission->id,
        ]);
    }

    public function test_super_admin_cannot_set_a_designation_as_its_own_parent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $designation = Designation::create(['name' => 'BE', 'code' => 'BE', 'sort_order' => 40, 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->from(route('admin.designations.index'))
            ->put(route('admin.designations.update', $designation), [
                'name' => 'BE',
                'code' => 'BE',
                'parent_id' => $designation->id,
                'sort_order' => 40,
            ]);

        $response->assertRedirect(route('admin.designations.index'));
        $response->assertSessionHasErrors('parent_id');
    }

    public function test_super_admin_can_move_a_designation_down_in_the_same_hierarchy_level(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $first = Designation::create(['name' => 'BDE', 'code' => 'BDE', 'sort_order' => 10, 'is_active' => true]);
        $second = Designation::create(['name' => 'BE', 'code' => 'BE', 'sort_order' => 20, 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.designations.move', $first), [
            'direction' => 'down',
        ]);

        $response->assertRedirect(route('admin.designations.index'));
        $this->assertDatabaseHas('designations', ['id' => $first->id, 'sort_order' => 20]);
        $this->assertDatabaseHas('designations', ['id' => $second->id, 'sort_order' => 10]);
    }

    public function test_super_admin_can_delete_a_designation_assigned_to_employees(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $designation = Designation::create([
            'name' => 'Sales Manager',
            'sort_order' => 10,
            'is_active' => true,
        ]);
        $child = Designation::create([
            'name' => 'Sales Executive',
            'parent_id' => $designation->id,
            'sort_order' => 20,
            'is_active' => true,
        ]);
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'designation' => $designation->name,
            'designation_id' => $designation->id,
            'is_active' => true,
        ]);

        $indexResponse = $this->actingAs($admin)->get(route('admin.designations.index'));

        $indexResponse->assertOk();
        $indexResponse->assertSee(route('admin.designations.destroy', $designation));
        $indexResponse->assertSee('Permanently delete this designation?', false);

        $response = $this->delete(route('admin.designations.destroy', $designation));

        $response->assertRedirect(route('admin.designations.index'));
        $this->assertDatabaseMissing('designations', ['id' => $designation->id]);
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'designation' => null,
            'designation_id' => null,
        ]);
        $this->assertDatabaseHas('designations', [
            'id' => $child->id,
            'parent_id' => null,
        ]);
    }

    public function test_employee_cannot_manage_designation_hierarchy(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'is_active' => true]);

        $this->actingAs($employee)
            ->get(route('admin.designations.index'))
            ->assertForbidden();
    }
}
