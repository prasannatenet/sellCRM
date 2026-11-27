<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_delete_a_team_from_the_teams_list(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'North Sales',
            'code' => 'NORTH',
            'is_active' => true,
        ]);

        $listResponse = $this->actingAs($admin)->get(route('admin.teams.index'));

        $listResponse->assertOk();
        $listResponse->assertSee(route('admin.teams.destroy', $team));
        $listResponse->assertSee('Delete this team?', false);

        $response = $this->delete(route('admin.teams.destroy', $team));

        $response->assertRedirect(route('admin.teams.index'));
        $this->assertSoftDeleted('teams', ['id' => $team->id]);
    }
}
