<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadLocationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_country_state_and_city_in_order(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $countryResponse = $this->actingAs($admin)->post(route('admin.locations.countries.store'), [
            'name' => 'Canada',
        ]);
        $countryResponse->assertRedirect(route('admin.locations.index'));
        $country = Country::where('name', 'Canada')->firstOrFail();

        $stateResponse = $this->post(route('admin.locations.states.store'), [
            'country_id' => $country->id,
            'name' => 'Ontario',
        ]);
        $stateResponse->assertRedirect(route('admin.locations.index'));
        $state = State::where('name', 'Ontario')->firstOrFail();

        $cityResponse = $this->post(route('admin.locations.cities.store'), [
            'state_id' => $state->id,
            'name' => 'Toronto',
        ]);
        $cityResponse->assertRedirect(route('admin.locations.index'));

        $this->assertDatabaseHas('countries', ['id' => $country->id, 'name' => 'Canada']);
        $this->assertDatabaseHas('states', [
            'id' => $state->id,
            'country_id' => $country->id,
            'name' => 'Ontario',
        ]);
        $this->assertDatabaseHas('cities', [
            'state_id' => $state->id,
            'name' => 'Toronto',
        ]);

        $this->get(route('admin.locations.index'))
            ->assertOk()
            ->assertSee('Canada')
            ->assertSee('Ontario')
            ->assertSee('Toronto');
    }

    public function test_city_name_must_be_unique_within_its_state(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $country = Country::create(['name' => 'Canada']);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Ontario',
        ]);
        City::create([
            'state_id' => $state->id,
            'name' => 'Toronto',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.locations.index'))
            ->post(route('admin.locations.cities.store'), [
                'state_id' => $state->id,
                'name' => 'Toronto',
            ]);

        $response->assertRedirect(route('admin.locations.index'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('cities', 1);
    }

    public function test_employee_cannot_manage_lead_locations(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('admin.locations.index'))
            ->assertForbidden();
    }
}
