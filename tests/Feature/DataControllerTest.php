<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\Data;
use App\Models\Industry;
use App\Models\Permission;
use App\Models\State;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_folder_groups_data_into_industry_folders(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);

        $this->createDataRecord('November Factory One', $manufacturing, $admin, '2026-11');
        $this->createDataRecord('November Factory Two', $manufacturing, $admin, '2026-11');
        $this->createDataRecord('November Hotel', $hospitality, $admin, '2026-11');
        $this->createDataRecord('December Factory', $manufacturing, $admin, '2026-12');
        $this->createDataRecord('November Unassigned', null, $admin, '2026-11');

        $response = $this->actingAs($admin)
            ->get(route('data.index', ['month' => '2026-11']));

        $response->assertOk()
            ->assertSeeText('Manufacturing')
            ->assertSeeText('Hospitality')
            ->assertSeeText('Unassigned industry')
            ->assertSeeText('2 records')
            ->assertSeeText('1 record')
            ->assertDontSee('November Factory One');
    }

    public function test_legacy_leads_urls_redirect_to_the_renamed_data_pages(): void
    {
        $this->get('/leads?month=2026-11')
            ->assertStatus(301)
            ->assertRedirect(route('data.index', ['month' => '2026-11']));

        $this->get('/leads/imports')
            ->assertStatus(301)
            ->assertRedirect(route('data.imports.index'));
    }

    public function test_selected_industry_folder_groups_matching_data_by_city(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);
        $state = $this->createState('Maharashtra');
        $pune = $this->createCity('Pune', $state);
        $mumbai = $this->createCity('Mumbai', $state);

        $this->createDataRecord('Matching Factory', $manufacturing, $admin, '2026-11', $pune);
        $this->createDataRecord('Other City Factory', $manufacturing, $admin, '2026-11', $mumbai);
        $this->createDataRecord('Different Industry Hotel', $hospitality, $admin, '2026-11', $mumbai);
        $this->createDataRecord('Different Month Factory', $manufacturing, $admin, '2026-12', $pune);

        $response = $this->actingAs($admin)
            ->get(route('data.index', [
                'month' => '2026-11',
                'industry' => $manufacturing->id,
            ]));

        $response->assertOk()
            ->assertSeeText('Pune, Maharashtra')
            ->assertSeeText('Mumbai, Maharashtra')
            ->assertDontSee('Matching Factory')
            ->assertDontSee('Different Industry Hotel');

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $manufacturing->id,
            'city' => $pune->id,
        ]))
            ->assertOk()
            ->assertSeeText('Matching Factory')
            ->assertDontSee('Other City Factory')
            ->assertDontSee('Different Month Factory')
            ->assertDontSee('Different Industry Hotel');
    }

    public function test_unassigned_city_folder_keeps_existing_data_accessible(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $this->createDataRecord('Legacy Factory', $manufacturing, $admin, '2026-11');

        $this->actingAs($admin)
            ->get(route('data.index', [
                'month' => '2026-11',
                'industry' => $manufacturing->id,
            ]))
            ->assertOk()
            ->assertSeeText('Unassigned city')
            ->assertDontSeeText('Legacy Factory');

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $manufacturing->id,
            'city' => 'unassigned',
        ]))
            ->assertOk()
            ->assertSeeText('Legacy Factory');
    }

    public function test_unassigned_industry_folder_only_shows_data_without_an_industry(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);

        $this->createDataRecord('Unassigned Factory', null, $admin, '2026-11');
        $this->createDataRecord('Assigned Factory', $manufacturing, $admin, '2026-11');

        $response = $this->actingAs($admin)
            ->get(route('data.index', [
                'month' => '2026-11',
                'industry' => 'unassigned',
                'city' => 'unassigned',
            ]));

        $response->assertOk()
            ->assertSeeText('Unassigned Factory')
            ->assertSeeText('Unassigned city')
            ->assertDontSee('Assigned Factory');
    }

    public function test_industry_folders_and_data_only_include_the_logged_in_owners_records(): void
    {
        $employee = $this->employeeWithDataPermission();
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);

        $this->createDataRecord('My Factory', $manufacturing, $employee, '2026-11');
        $this->createDataRecord('Other Owners Factory', $manufacturing, $otherEmployee, '2026-11');
        $this->createDataRecord('Other Owners Hotel', $hospitality, $otherEmployee, '2026-11');

        $this->actingAs($employee)
            ->get(route('data.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSeeText('Manufacturing')
            ->assertSeeText('1 record')
            ->assertDontSeeText('Hospitality');

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $manufacturing->id,
        ]))
            ->assertOk()
            ->assertSeeText('Unassigned city')
            ->assertDontSee('My Factory');

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $manufacturing->id,
            'city' => 'unassigned',
        ]))
            ->assertOk()
            ->assertSeeText('My Factory')
            ->assertDontSee('Other Owners Factory');
    }

    public function test_team_leader_can_open_the_data_page_and_only_sees_records_allocated_to_them(): void
    {
        $leader = User::factory()->create([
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
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $this->createDataRecord('Head Assigned Factory', null, $leader, '2026-11');
        $this->createDataRecord('Other Employee Factory', null, $otherEmployee, '2026-11');

        $this->actingAs($leader)
            ->get(route('data.index', [
                'month' => '2026-11',
                'industry' => 'unassigned',
                'city' => 'unassigned',
            ]))
            ->assertOk()
            ->assertSeeText('Head Assigned Factory')
            ->assertDontSeeText('Other Employee Factory');
    }

    public function test_employee_without_data_permission_cannot_open_the_data_page(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('data.index'))
            ->assertForbidden();
    }

    #[DataProvider('dataTypes')]
    public function test_super_admin_can_update_a_data_to_each_supported_type(string $dataType): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->createCity('Pune', $this->createState('Maharashtra'));
        $dataRecord = $this->createDataRecord('Status Data', $industry, $admin, '2026-11', $city);
        $folderUrl = route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
        ]);

        $response = $this->actingAs($admin)
            ->from($folderUrl)
            ->patch(route('data.data-type.update', $dataRecord), ['data_type' => $dataType]);

        $response->assertRedirect($folderUrl)
            ->assertSessionHas('success', 'Data type updated.');
        $this->assertDatabaseHas('data', [
            'id' => $dataRecord->id,
            'data_type' => $dataType,
        ]);
    }

    public static function dataTypes(): array
    {
        return [
            'no data' => ['No Leads'],
            'qualified data' => ['Qualified Leads'],
            'warm data' => ['Warm Leads'],
            'cold data' => ['Cold Leads'],
            'call me back' => ['Call Me Back'],
            'qualified meeting' => ['Qualified-Meeeting OK'],
            'qualified transfer' => ['Qualified -Transfer Now'],
            'unreliable data' => ['Unreliable Data'],
        ];
    }

    public function test_data_type_dropdown_shows_each_value_with_its_own_color(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->createCity('Pune', $this->createState('Maharashtra'));
        $this->createDataRecord('Status Data', $industry, $admin, '2026-11', $city);

        $response = $this->actingAs($admin)->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
        ]));

        $response->assertOk();
        foreach (Data::DATA_TYPE_COLORS as $dataType => $color) {
            $response->assertSee($dataType)
                ->assertSee('data-color="'.$color.'"', false);
        }

        $response->assertSee('name="search"', false)
            ->assertSee('name="status"', false)
            ->assertSee('font-size: 14px;', false)
            ->assertSee('font-size: 12px;', false);
    }

    public function test_city_data_can_be_filtered_by_type_and_search_text(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->createCity('Pune', $this->createState('Maharashtra'));
        Data::create([
            'owner_id' => $admin->id,
            'city_id' => $city->id,
            'industry_id' => $industry->id,
            'data_month' => '2026-11-01',
            'business_name' => 'Acme Movers',
            'contact_name' => 'Jane Example',
            'data_type' => 'Qualified Leads',
        ]);
        Data::create([
            'owner_id' => $admin->id,
            'city_id' => $city->id,
            'industry_id' => $industry->id,
            'data_month' => '2026-11-01',
            'business_name' => 'Other Movers',
            'data_type' => 'Qualified Leads',
        ]);
        Data::create([
            'owner_id' => $admin->id,
            'city_id' => $city->id,
            'industry_id' => $industry->id,
            'data_month' => '2026-11-01',
            'business_name' => 'Acme Travel',
            'data_type' => 'Warm Leads',
        ]);

        $response = $this->actingAs($admin)->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
            'status' => 'Qualified Leads',
            'search' => 'Jane',
        ]));

        $response->assertOk()
            ->assertSeeText('Acme Movers')
            ->assertDontSeeText('Other Movers')
            ->assertDontSeeText('Acme Travel');
    }

    public function test_ajax_data_type_update_returns_json_without_a_page_redirect(): void
    {
        $employee = $this->employeeWithDataPermission();
        $dataRecord = $this->createDataRecord('Owned Data', null, $employee, '2026-11');

        $response = $this->actingAs($employee)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->patch(route('data.data-type.update', $dataRecord), ['data_type' => 'Qualified Leads']);

        $response->assertOk()->assertJson([
            'message' => 'Data type updated.',
            'data_type' => 'Qualified Leads',
        ]);
        $this->assertDatabaseHas('data', [
            'id' => $dataRecord->id,
            'data_type' => 'Qualified Leads',
        ]);
    }

    public function test_employee_can_update_a_data_type_for_their_own_data_record(): void
    {
        $employee = $this->employeeWithDataPermission();
        $dataRecord = $this->createDataRecord('Owned Data', null, $employee, '2026-11');

        $response = $this->actingAs($employee)
            ->patch(route('data.data-type.update', $dataRecord), ['data_type' => 'Qualified Leads']);

        $response->assertRedirect();
        $this->assertDatabaseHas('data', [
            'id' => $dataRecord->id,
            'data_type' => 'Qualified Leads',
        ]);
    }

    public function test_invalid_data_type_is_rejected_without_changing_the_data_record(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $dataRecord = $this->createDataRecord('Status Data', null, $admin, '2026-11');

        $response = $this->actingAs($admin)
            ->patch(route('data.data-type.update', $dataRecord), ['data_type' => 'Hot']);

        $response->assertSessionHasErrors('data_type');
        $this->assertDatabaseHas('data', [
            'id' => $dataRecord->id,
            'data_type' => null,
        ]);
    }

    public function test_employee_cannot_change_another_owners_data_type(): void
    {
        $employee = $this->employeeWithDataPermission();
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $dataRecord = $this->createDataRecord('Other Employee Data', null, $otherEmployee, '2026-11');

        $this->actingAs($employee)
            ->patch(route('data.data-type.update', $dataRecord), ['data_type' => 'Qualified Leads'])
            ->assertNotFound();

        $this->assertDatabaseHas('data', [
            'id' => $dataRecord->id,
            'data_type' => null,
        ]);
    }

    private function createDataRecord(
        string $businessName,
        ?Industry $industry,
        User $owner,
        ?string $month,
        ?City $city = null,
    ): Data {
        return Data::create([
            'owner_id' => $owner->id,
            'city_id' => $city?->id,
            'industry_id' => $industry?->id,
            'data_month' => $month === null ? null : $month.'-01',
            'business_name' => $businessName,
        ]);
    }

    private function createState(string $name): State
    {
        $country = Country::create(['name' => $name.' Country']);

        return State::create([
            'country_id' => $country->id,
            'name' => $name,
        ]);
    }

    private function createCity(string $name, State $state): City
    {
        return City::create([
            'state_id' => $state->id,
            'name' => $name,
        ]);
    }

    private function employeeWithDataPermission(): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'Sales Team',
            'code' => 'SALES',
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $permission = Permission::create([
            'name' => 'Data',
            'slug' => 'data',
            'group' => 'Sales',
        ]);
        $membership->permissions()->attach($permission);

        return $employee;
    }
}
