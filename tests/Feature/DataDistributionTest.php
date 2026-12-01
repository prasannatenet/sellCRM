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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_distribution_links_preserve_month_industry_and_city_scope(): void
    {
        $admin = $this->superAdmin();
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->city();
        $this->createData('North Factory', $admin, $industry, $city, '2026-11');

        $this->actingAs($admin)
            ->get(route('data.index'))
            ->assertOk()
            ->assertSee('js-data-distribution', false)
            ->assertSee(htmlspecialchars(route('data.distribution.create', [
                'month' => '2026-11',
            ]), ENT_QUOTES), false);

        $this->get(route('data.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee(htmlspecialchars(route('data.distribution.create', [
                'month' => '2026-11',
                'industry' => $industry->id,
            ]), ENT_QUOTES), false);

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
        ]))
            ->assertOk()
            ->assertSee(htmlspecialchars(route('data.distribution.create', [
                'month' => '2026-11',
                'industry' => $industry->id,
                'city' => $city->id,
            ]), ENT_QUOTES), false);

        $this->get(route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
        ]))
            ->assertOk()
            ->assertSee(htmlspecialchars(route('data.distribution.create', [
                'month' => '2026-11',
                'industry' => $industry->id,
                'city' => $city->id,
            ]), ENT_QUOTES), false);
    }

    public function test_distribution_form_can_load_as_a_modal_and_returns_exact_recipient_assignments(): void
    {
        $admin = $this->superAdmin();
        $firstEmployee = $this->employee('First Recipient');
        $secondEmployee = $this->employee('Second Recipient');
        $firstRecord = $this->createData('First Factory', $admin, null, null, '2026-11');
        $secondRecord = $this->createData('Second Factory', $admin, null, null, '2026-11');
        $thirdRecord = $this->createData('Third Factory', $admin, null, null, '2026-11');

        $this->actingAs($admin)
            ->get(route('data.distribution.create', ['month' => '2026-11']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSee('data-distribution-modal-title', false)
            ->assertSee('data-distribution-form', false)
            ->assertDontSee('<!DOCTYPE html>', false);

        $this->postJson(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'employees',
            'employee_ids' => [$firstEmployee->id, $secondEmployee->id],
            'allocation_mode' => 'all',
        ])
            ->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('allocations.0.recipient_name', 'First Recipient')
            ->assertJsonPath('allocations.0.count', 2)
            ->assertJsonPath('allocations.0.data.0.id', $firstRecord->id)
            ->assertJsonPath('allocations.0.data.0.business_name', 'First Factory')
            ->assertJsonPath('allocations.0.data.1.id', $thirdRecord->id)
            ->assertJsonPath('allocations.1.recipient_name', 'Second Recipient')
            ->assertJsonPath('allocations.1.count', 1)
            ->assertJsonPath('allocations.1.data.0.id', $secondRecord->id);
    }

    public function test_newly_allocated_data_is_shown_on_the_employee_dashboard(): void
    {
        $admin = $this->superAdmin();
        $employee = $this->employee('Dashboard Recipient');
        $team = Team::create([
            'name' => 'Dashboard Team',
            'code' => 'DASHBOARD',
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        $dataPermission = Permission::create([
            'name' => 'Data',
            'slug' => 'data',
            'group' => 'CRM',
        ]);
        $membership->permissions()->sync([$dataPermission->id]);

        $allocatedRecord = $this->createData('Previously Created Factory', $admin, null, null, '2026-11');
        $allocatedRecord->forceFill([
            'created_at' => now()->subMonths(3),
            'updated_at' => now()->subMonths(3),
        ])->save();

        for ($recordNumber = 1; $recordNumber <= 5; $recordNumber++) {
            $existingRecord = $this->createData(
                "Existing Employee Record {$recordNumber}",
                $employee,
                null,
                null,
                '2026-10',
            );
            $existingRecord->forceFill([
                'created_at' => now()->subMonth(),
                'updated_at' => now()->subMonth(),
            ])->save();
        }

        $this->actingAs($admin)
            ->post(route('data.distribution.store'), [
                'month' => '2026-11',
                'target_type' => 'employees',
                'employee_ids' => [$employee->id],
                'allocation_mode' => 'all',
            ])
            ->assertRedirect();

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Previously Created Factory')
            ->assertDontSeeText('Existing Employee Record 1');
    }

    public function test_allocation_preview_shows_each_record_recipient_without_reassigning_data(): void
    {
        $admin = $this->superAdmin();
        $firstEmployee = $this->employee('First Recipient');
        $secondEmployee = $this->employee('Second Recipient');
        $firstRecord = $this->createData('First Factory', $admin, null, null, '2026-11');
        $secondRecord = $this->createData('Second Factory', $admin, null, null, '2026-11');
        $thirdRecord = $this->createData('Third Factory', $admin, null, null, '2026-11');
        $payload = [
            'month' => '2026-11',
            'target_type' => 'employees',
            'employee_ids' => [$firstEmployee->id, $secondEmployee->id],
            'allocation_mode' => 'all',
        ];

        $this->actingAs($admin)
            ->get(route('data.distribution.create', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Preview allocation')
            ->assertSee('Distribute data');

        $this->actingAs($admin)
            ->postJson(route('data.distribution.preview'), $payload)
            ->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('allocations.0.recipient_name', 'First Recipient')
            ->assertJsonPath('allocations.0.data.0.id', $firstRecord->id)
            ->assertJsonPath('allocations.0.data.1.id', $thirdRecord->id)
            ->assertJsonPath('allocations.1.recipient_name', 'Second Recipient')
            ->assertJsonPath('allocations.1.data.0.id', $secondRecord->id);

        $this->post(route('data.distribution.preview'), $payload)
            ->assertOk()
            ->assertSee('Allocation preview')
            ->assertSee('First Recipient')
            ->assertSee('First Factory')
            ->assertSee('Second Factory')
            ->assertSee('Third Factory');

        foreach ([$firstRecord, $secondRecord, $thirdRecord] as $record) {
            $this->assertDatabaseHas('data', [
                'id' => $record->id,
                'owner_id' => $admin->id,
            ]);
        }
    }

    public function test_team_distribution_assigns_all_records_to_the_active_leader_and_tracks_the_team(): void
    {
        $admin = $this->superAdmin();
        $previousOwner = $this->employee('Previous Owner');
        $leader = User::factory()->create([
            'name' => 'Team Leader',
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $firstEmployee = $this->employee('First Employee');
        $secondEmployee = $this->employee('Second Employee');
        $inactiveMember = $this->employee('Inactive Member');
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
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $firstEmployee->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $secondEmployee->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $inactiveMember->id,
            'is_active' => false,
        ]);

        $novemberRecords = [
            $this->createData('November One', $admin, null, null, '2026-11'),
            $this->createData('November Two', $previousOwner, null, null, '2026-11'),
            $this->createData('November Three', $admin, null, null, '2026-11'),
            $this->createData('November Four', $admin, null, null, '2026-11'),
        ];
        $decemberRecord = $this->createData('December Record', $admin, null, null, '2026-12');

        $response = $this->actingAs($admin)->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'team',
            'team_id' => $team->id,
            'allocation_mode' => 'all',
        ]);

        $response->assertRedirect(route('data.index', ['month' => '2026-11']))
            ->assertSessionHas('success', '4 data records were distributed.');
        foreach ($novemberRecords as $record) {
            $this->assertDatabaseHas('data', [
                'id' => $record->id,
                'owner_id' => $leader->id,
                'allocated_team_id' => $team->id,
            ]);
        }
        $this->assertDatabaseHas('data', [
            'id' => $decemberRecord->id,
            'owner_id' => $admin->id,
        ]);
        $this->assertDatabaseMissing('data', [
            'id' => $novemberRecords[1]->id,
            'owner_id' => $previousOwner->id,
        ]);
        $this->assertDatabaseMissing('data', [
            'id' => $novemberRecords[0]->id,
            'owner_id' => $inactiveMember->id,
        ]);
    }

    public function test_team_leader_can_allocate_their_assigned_data_to_active_team_members(): void
    {
        $admin = $this->superAdmin();
        $leader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $member = $this->employee('Leader Team Member');
        $inactiveMember = $this->employee('Inactive Team Member');
        $otherMember = $this->employee('Other Team Member');
        $team = Team::create([
            'name' => 'Leader Team',
            'code' => 'LEADER',
            'leader_id' => $leader->id,
            'is_active' => true,
        ]);
        $otherTeamLeader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $otherTeam = Team::create([
            'name' => 'Other Team',
            'code' => 'OTHER',
            'leader_id' => $otherTeamLeader->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $inactiveMember->id,
            'is_active' => false,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $otherMember->id,
            'is_active' => true,
        ]);

        $assignedRecord = $this->createData('Admin Assigned Record', $leader, null, null, '2026-11');
        $adminRecord = $this->createData('Unassigned Admin Record', $admin, null, null, '2026-11');

        $this->actingAs($leader)
            ->get(route('data.distribution.create', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('name="target_type" value="employees"', false)
            ->assertSee('Leader Team Member')
            ->assertDontSee('Inactive Team Member')
            ->assertDontSee('Other Team Member')
            ->assertDontSee('distribution-target-type', false);

        $this->postJson(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'employees',
            'employee_ids' => [$member->id],
            'allocation_mode' => 'all',
        ])
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('allocations.0.recipient_name', 'Leader Team Member');

        $this->assertDatabaseHas('data', [
            'id' => $assignedRecord->id,
            'owner_id' => $member->id,
            'allocated_team_id' => null,
        ]);
        $this->assertDatabaseHas('data', [
            'id' => $adminRecord->id,
            'owner_id' => $admin->id,
        ]);
    }

    public function test_team_leader_cannot_distribute_to_an_employee_outside_their_teams(): void
    {
        $leader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $ownMember = $this->employee('Own Team Member');
        $otherMember = $this->employee('Other Team Member');
        $ownTeam = Team::create([
            'name' => 'Leader Team',
            'code' => 'LEADER',
            'leader_id' => $leader->id,
            'is_active' => true,
        ]);
        $otherLeader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        $otherTeam = Team::create([
            'name' => 'Other Team',
            'code' => 'OTHER',
            'leader_id' => $otherLeader->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $ownTeam->id,
            'user_id' => $ownMember->id,
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $otherTeam->id,
            'user_id' => $otherMember->id,
            'is_active' => true,
        ]);
        $record = $this->createData('Still Assigned to Leader', $leader, null, null, '2026-11');

        $this->actingAs($leader)
            ->post(route('data.distribution.store'), [
                'month' => '2026-11',
                'target_type' => 'employees',
                'employee_ids' => [$otherMember->id],
                'allocation_mode' => 'all',
            ])
            ->assertSessionHasErrors('employee_ids');

        $this->assertDatabaseHas('data', [
            'id' => $record->id,
            'owner_id' => $leader->id,
        ]);

        $this->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'team',
            'team_id' => $ownTeam->id,
            'allocation_mode' => 'all',
        ])->assertSessionHasErrors('target_type');
    }

    public function test_team_leader_without_active_team_members_cannot_distribute_data(): void
    {
        $leader = User::factory()->create([
            'role' => User::ROLE_TEAM_LEADER,
            'is_active' => true,
        ]);
        Team::create([
            'name' => 'Empty Team',
            'code' => 'EMPTY',
            'leader_id' => $leader->id,
            'is_active' => true,
        ]);

        $this->actingAs($leader)
            ->get(route('data.distribution.create', ['month' => '2026-11']))
            ->assertForbidden();
    }

    public function test_employee_distribution_clears_previous_team_folder_assignment(): void
    {
        $admin = $this->superAdmin();
        $employee = $this->employee('Individual Recipient');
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
        $record = $this->createData('Previously Team Allocated', $admin, null, null, '2026-11');

        $this->actingAs($admin)->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'team',
            'team_id' => $team->id,
            'allocation_mode' => 'all',
        ])->assertRedirect();

        $this->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'employees',
            'employee_ids' => [$employee->id],
            'allocation_mode' => 'all',
        ])->assertRedirect();

        $this->assertDatabaseHas('data', [
            'id' => $record->id,
            'owner_id' => $employee->id,
            'allocated_team_id' => null,
        ]);
    }

    public function test_team_distribution_requires_an_active_leader_instead_of_falling_back_to_members(): void
    {
        $admin = $this->superAdmin();
        $member = $this->employee('Team Member');
        $team = Team::create([
            'name' => 'Leaderless Team',
            'code' => 'LEADERLESS',
            'is_active' => true,
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $member->id,
            'is_active' => true,
        ]);
        $record = $this->createData('Undistributed Factory', $admin, null, null, '2026-11');

        $this->actingAs($admin)
            ->get(route('data.distribution.create', ['month' => '2026-11']))
            ->assertOk()
            ->assertDontSee('Leaderless Team');

        $this->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'team',
            'team_id' => $team->id,
            'allocation_mode' => 'all',
        ])
            ->assertSessionHasErrors('team_id');

        $this->assertDatabaseHas('data', [
            'id' => $record->id,
            'owner_id' => $admin->id,
            'allocated_team_id' => null,
        ]);
    }

    public function test_city_distribution_assigns_the_requested_count_of_newest_matching_records(): void
    {
        $admin = $this->superAdmin();
        $firstEmployee = $this->employee('First Recipient');
        $secondEmployee = $this->employee('Second Recipient');
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->city();
        $oldest = $this->createData('Target Oldest', $admin, $industry, $city, '2026-11', 'Warm Leads');
        $middle = $this->createData('Target Middle', $admin, $industry, $city, '2026-11', 'Warm Leads');
        $newest = $this->createData('Target Newest', $admin, $industry, $city, '2026-11', 'Warm Leads');
        $differentStatus = $this->createData('Target Cold', $admin, $industry, $city, '2026-11', 'Cold Leads');

        DB::table('data')->where('id', $oldest->id)->update(['created_at' => '2026-11-01 10:00:00']);
        DB::table('data')->where('id', $middle->id)->update(['created_at' => '2026-11-02 10:00:00']);
        DB::table('data')->where('id', $newest->id)->update(['created_at' => '2026-11-03 10:00:00']);
        DB::table('data')->where('id', $differentStatus->id)->update(['created_at' => '2026-11-04 10:00:00']);

        $response = $this->actingAs($admin)->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
            'status' => 'Warm Leads',
            'search' => 'Target',
            'target_type' => 'employees',
            'employee_ids' => [$firstEmployee->id, $secondEmployee->id],
            'allocation_mode' => 'count',
            'count' => 2,
        ]);

        $response->assertRedirect(route('data.index', [
            'month' => '2026-11',
            'industry' => $industry->id,
            'city' => $city->id,
            'status' => 'Warm Leads',
            'search' => 'Target',
        ]));
        $this->assertDatabaseHas('data', [
            'id' => $newest->id,
            'owner_id' => $firstEmployee->id,
        ]);
        $this->assertDatabaseHas('data', [
            'id' => $middle->id,
            'owner_id' => $secondEmployee->id,
        ]);
        $this->assertDatabaseHas('data', [
            'id' => $oldest->id,
            'owner_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('data', [
            'id' => $differentStatus->id,
            'owner_id' => $admin->id,
        ]);
    }

    public function test_city_distribution_rejects_a_count_larger_than_the_scope(): void
    {
        $admin = $this->superAdmin();
        $employee = $this->employee('Recipient');
        $industry = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $city = $this->city();
        $record = $this->createData('Single Record', $admin, $industry, $city, '2026-11');

        $this->actingAs($admin)
            ->from(route('data.distribution.create', [
                'month' => '2026-11',
                'industry' => $industry->id,
                'city' => $city->id,
            ]))
            ->post(route('data.distribution.store'), [
                'month' => '2026-11',
                'industry' => $industry->id,
                'city' => $city->id,
                'target_type' => 'employees',
                'employee_ids' => [$employee->id],
                'allocation_mode' => 'count',
                'count' => 2,
            ])
            ->assertRedirect(route('data.distribution.create', [
                'month' => '2026-11',
                'industry' => $industry->id,
                'city' => $city->id,
            ]))
            ->assertSessionHasErrors('count');

        $this->assertDatabaseHas('data', [
            'id' => $record->id,
            'owner_id' => $admin->id,
        ]);
    }

    public function test_user_without_distribution_permission_cannot_open_or_submit_distribution(): void
    {
        $employee = $this->employee('Regular Employee');

        $this->actingAs($employee)
            ->get(route('data.distribution.create', ['month' => '2026-11']))
            ->assertForbidden();

        $this->get(route('data.distribution.allocations'))
            ->assertForbidden();

        $this->post(route('data.distribution.store'), [
            'month' => '2026-11',
            'target_type' => 'employees',
            'employee_ids' => [$employee->id],
            'allocation_mode' => 'all',
        ])->assertForbidden();
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    private function employee(string $name): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
    }

    private function city(): City
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN']);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Maharashtra',
            'code' => 'MH',
        ]);

        return City::create([
            'state_id' => $state->id,
            'name' => 'Pune',
        ]);
    }

    private function createData(
        string $name,
        User $owner,
        ?Industry $industry,
        ?City $city,
        string $month,
        ?string $dataType = null,
    ): Data {
        return Data::create([
            'owner_id' => $owner->id,
            'industry_id' => $industry?->id,
            'city_id' => $city?->id,
            'data_month' => $month.'-01',
            'business_name' => $name,
            'data_type' => $dataType,
        ]);
    }
}
