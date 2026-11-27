<?php

namespace Tests\Feature;

use App\Models\Designation;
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
