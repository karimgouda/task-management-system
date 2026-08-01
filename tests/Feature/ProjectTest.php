<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/projects', [
            'name' => 'Website Revamp',
            'description' => 'Redo the site',
            'status' => 'active',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Website Revamp')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('projects', ['name' => 'Website Revamp', 'user_id' => $user->id]);
    }

    public function test_creating_a_project_requires_a_name(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/projects', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_a_user_only_sees_their_own_projects(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Project::factory(2)->for($user)->create();
        Project::factory(3)->for($otherUser)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_a_user_can_view_their_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $project->id);
    }

    public function test_a_user_cannot_view_another_users_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_a_user_can_update_their_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create(['name' => 'Old name']);
        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$project->id}", ['name' => 'New name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name');
    }

    public function test_a_user_cannot_update_another_users_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$project->id}", ['name' => 'Hijacked'])
            ->assertForbidden();
    }

    public function test_a_user_can_delete_their_own_project_and_it_is_soft_deleted(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/projects/{$project->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_a_user_cannot_delete_another_users_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/projects/{$project->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'deleted_at' => null]);
    }
}
