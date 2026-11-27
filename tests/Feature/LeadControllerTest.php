<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\Lead;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_folder_groups_leads_into_industry_folders(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);

        $this->createLead('November Factory One', $manufacturing, $admin, '2026-11');
        $this->createLead('November Factory Two', $manufacturing, $admin, '2026-11');
        $this->createLead('November Hotel', $hospitality, $admin, '2026-11');
        $this->createLead('December Factory', $manufacturing, $admin, '2026-12');
        $this->createLead('November Unassigned', null, $admin, '2026-11');

        $response = $this->actingAs($admin)
            ->get(route('leads.index', ['month' => '2026-11']));

        $response->assertOk()
            ->assertSeeText('Manufacturing')
            ->assertSeeText('Hospitality')
            ->assertSeeText('Unassigned industry')
            ->assertSeeText('2 leads')
            ->assertSeeText('1 lead')
            ->assertDontSee('November Factory One');
    }

    public function test_selected_industry_folder_only_shows_leads_from_that_month_and_industry(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);

        $this->createLead('Matching Factory', $manufacturing, $admin, '2026-11');
        $this->createLead('Different Industry Hotel', $hospitality, $admin, '2026-11');
        $this->createLead('Different Month Factory', $manufacturing, $admin, '2026-12');

        $response = $this->actingAs($admin)
            ->get(route('leads.index', [
                'month' => '2026-11',
                'industry' => $manufacturing->id,
            ]));

        $response->assertOk()
            ->assertSeeText('Matching Factory')
            ->assertSeeText('Manufacturing')
            ->assertDontSee('Different Industry Hotel')
            ->assertDontSee('Different Month Factory');
    }

    public function test_unassigned_industry_folder_only_shows_leads_without_an_industry(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);

        $this->createLead('Unassigned Factory', null, $admin, '2026-11');
        $this->createLead('Assigned Factory', $manufacturing, $admin, '2026-11');

        $response = $this->actingAs($admin)
            ->get(route('leads.index', [
                'month' => '2026-11',
                'industry' => 'unassigned',
            ]));

        $response->assertOk()
            ->assertSeeText('Unassigned Factory')
            ->assertSeeText('Unassigned industry')
            ->assertDontSee('Assigned Factory');
    }

    public function test_industry_folders_and_leads_only_include_the_logged_in_owners_leads(): void
    {
        $employee = $this->employeeWithLeadPermission();
        $otherEmployee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $manufacturing = Industry::create(['name' => 'Manufacturing', 'code' => 'MFG']);
        $hospitality = Industry::create(['name' => 'Hospitality', 'code' => 'HSP']);

        $this->createLead('My Factory', $manufacturing, $employee, '2026-11');
        $this->createLead('Other Owners Factory', $manufacturing, $otherEmployee, '2026-11');
        $this->createLead('Other Owners Hotel', $hospitality, $otherEmployee, '2026-11');

        $this->actingAs($employee)
            ->get(route('leads.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSeeText('Manufacturing')
            ->assertSeeText('1 lead')
            ->assertDontSeeText('Hospitality');

        $this->get(route('leads.index', [
            'month' => '2026-11',
            'industry' => $manufacturing->id,
        ]))
            ->assertOk()
            ->assertSeeText('My Factory')
            ->assertDontSee('Other Owners Factory');
    }

    private function createLead(
        string $businessName,
        ?Industry $industry,
        User $owner,
        ?string $month,
    ): Lead {
        return Lead::create([
            'owner_id' => $owner->id,
            'industry_id' => $industry?->id,
            'lead_month' => $month === null ? null : $month.'-01',
            'business_name' => $businessName,
        ]);
    }

    private function employeeWithLeadPermission(): User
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
            'name' => 'Leads',
            'slug' => 'leads',
            'group' => 'Sales',
        ]);
        $membership->permissions()->attach($permission);

        return $employee;
    }
}
