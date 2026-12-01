<?php

namespace Tests\Feature;

use App\Models\Data;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndustryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_an_industry_with_an_uppercase_unique_code(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.industries.store'), [
            'name' => 'Packer & Mover',
            'code' => 'packer_mover',
        ]);

        $response->assertRedirect(route('admin.industries.index'));
        $this->assertDatabaseHas('industries', [
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $this->get(route('admin.industries.index'))
            ->assertOk()
            ->assertSee('Packer & Mover')
            ->assertSee('PACKER_MOVER')
            ->assertSee('Edit')
            ->assertSee('Delete');
    }

    public function test_industry_code_must_be_unique_without_regard_to_letter_case(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        Industry::create([
            'name' => 'Tour and Travel',
            'code' => 'TOUR_TRAVEL',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.industries.index'))
            ->post(route('admin.industries.store'), [
                'name' => 'Travel Services',
                'code' => 'tour_travel',
            ]);

        $response->assertRedirect(route('admin.industries.index'));
        $response->assertSessionHasErrors('code');
        $this->assertDatabaseCount('industries', 1);
    }

    public function test_employee_cannot_manage_industry_types(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.industries.index'))
            ->assertForbidden();
        $this->put(route('admin.industries.update', $industry), [
            'name' => 'Updated Industry',
            'code' => 'UPDATED',
        ])->assertForbidden();
        $this->delete(route('admin.industries.destroy', $industry))
            ->assertForbidden();
    }

    public function test_super_admin_can_edit_an_industry_without_changing_its_unique_code(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.industries.edit', $industry))
            ->assertOk()
            ->assertSee('Packer & Mover');

        $response = $this->put(route('admin.industries.update', $industry), [
            'name' => 'Moving Services',
            'code' => 'packer_mover',
        ]);

        $response->assertRedirect(route('admin.industries.index'));
        $this->assertDatabaseHas('industries', [
            'id' => $industry->id,
            'name' => 'Moving Services',
            'code' => 'PACKER_MOVER',
        ]);
    }

    public function test_industry_code_cannot_be_changed_to_another_industrys_code(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Moving Services', 'code' => 'MOVING']);
        Industry::create(['name' => 'Travel Services', 'code' => 'TRAVEL']);

        $response = $this->actingAs($admin)
            ->from(route('admin.industries.edit', $industry))
            ->put(route('admin.industries.update', $industry), [
                'name' => 'Moving Services',
                'code' => 'travel',
            ]);

        $response->assertRedirect(route('admin.industries.edit', $industry));
        $response->assertSessionHasErrors('code');
        $this->assertDatabaseHas('industries', ['id' => $industry->id, 'code' => 'MOVING']);
    }

    public function test_super_admin_can_delete_an_industry_without_data(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Moving Services', 'code' => 'MOVING']);

        $response = $this->actingAs($admin)->delete(route('admin.industries.destroy', $industry));

        $response->assertRedirect(route('admin.industries.index'));
        $this->assertDatabaseMissing('industries', ['id' => $industry->id]);
    }

    public function test_industry_with_data_cannot_be_deleted(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Moving Services', 'code' => 'MOVING']);
        $dataRecord = Data::create([
            'industry_id' => $industry->id,
            'business_name' => 'Example Data',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.industries.destroy', $industry));

        $response->assertRedirect(route('admin.industries.index'));
        $response->assertSessionHasErrors('industry');
        $this->assertDatabaseHas('industries', ['id' => $industry->id]);
        $this->assertDatabaseHas('data', ['id' => $dataRecord->id]);
    }
}
