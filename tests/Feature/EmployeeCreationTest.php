<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_employee_dropdown_shows_only_the_designation_name(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $parent = Designation::create([
            'name' => 'Sales Head',
            'code' => 'SH',
            'sort_order' => 10,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Executive',
            'code' => 'SE',
            'parent_id' => $parent->id,
            'sort_order' => 20,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.employees.create'));

        $response->assertOk();
        $response->assertSee('>Sales Executive</option>', false);
        $response->assertDontSee('Sales Head / Sales Executive');
        $response->assertDontSee('name="team_id"', false);
        $this->assertSame('Sales Executive', $designation->name);
    }

    public function test_super_admin_can_create_an_employee_with_the_requested_profile_fields(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Sales Executive',
            'code' => 'SE',
            'sort_order' => 50,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Rahul Sharma',
            'employee_id' => 'EMP-101',
            'mobile' => '9876543210',
            'email' => 'rahul@example.com',
            'address' => 'Pune, Maharashtra',
            'designation_id' => $designation->id,
            'password' => 'Secure@123',
            'password_confirmation' => 'Secure@123',
            'permission_ids' => [],
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'Rahul Sharma',
            'employee_id' => 'EMP-101',
            'mobile' => '9876543210',
            'email' => 'rahul@example.com',
            'address' => 'Pune, Maharashtra',
            'designation' => 'Sales Executive',
            'designation_id' => $designation->id,
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $employee = User::where('email', 'rahul@example.com')->firstOrFail();
        $this->assertDatabaseMissing('team_members', ['user_id' => $employee->id]);
    }

    public function test_address_is_optional_when_creating_an_employee(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $designation = Designation::create([
            'name' => 'Telecaller',
            'code' => 'TC',
            'sort_order' => 60,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.employees.store'), [
            'name' => 'Neha Singh',
            'employee_id' => 'EMP-102',
            'mobile' => '9876543211',
            'email' => 'neha@example.com',
            'designation_id' => $designation->id,
            'password' => 'Secure@123',
            'password_confirmation' => 'Secure@123',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'neha@example.com',
            'address' => null,
            'designation' => 'Telecaller',
        ]);
    }

    public function test_employee_creation_requires_name_id_mobile_email_designation_and_password(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->from(route('admin.employees.create'))
            ->post(route('admin.employees.store'), []);

        $response->assertRedirect(route('admin.employees.create'));
        $response->assertSessionHasErrors([
            'name',
            'employee_id',
            'mobile',
            'email',
            'designation_id',
            'password',
        ]);
    }

    public function test_employee_role_cannot_access_employee_creation(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('admin.employees.create'))
            ->assertForbidden();
    }
}
