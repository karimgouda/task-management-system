<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_a_task_under_their_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$project->id}/tasks", [
            'title' => 'Fix homepage bug',
            'priority' => 'high',
            'status' => 'todo',
            'due_date' => '2030-01-01',
        ]);

        $response->assertCreated()->assertJsonPath('data.title', 'Fix homepage bug');
        $this->assertDatabaseHas('tasks', ['title' => 'Fix homepage bug', 'project_id' => $project->id]);
    }

    public function test_a_user_cannot_create_a_task_under_another_users_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Sneaky task'])
            ->assertForbidden();
    }

    public function test_creating_a_task_requires_a_title(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$project->id}/tasks", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory(2)->for($project)->todo()->create();
        Task::factory(3)->for($project)->done()->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks?status=todo")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_tasks_can_be_filtered_by_priority(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory(2)->for($project)->create(['priority' => 'high']);
        Task::factory(3)->for($project)->create(['priority' => 'low']);
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks?priority=high")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_tasks_can_be_searched_by_title(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory()->for($project)->create(['title' => 'Fix homepage bug']);
        Task::factory()->for($project)->create(['title' => 'Write onboarding docs']);
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks?search=homepage")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Fix homepage bug');
    }

    public function test_a_user_cannot_list_tasks_of_another_users_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        Task::factory()->for($project)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$project->id}/tasks")
            ->assertForbidden();
    }

    public function test_a_user_can_update_their_own_task(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        $task = Task::factory()->for($project)->create(['status' => 'todo']);
        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$project->id}/tasks/{$task->id}", ['status' => 'done'])
            ->assertOk()
            ->assertJsonPath('data.status', 'done');
    }

    public function test_a_user_cannot_update_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        $task = Task::factory()->for($project)->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$project->id}/tasks/{$task->id}", ['status' => 'done'])
            ->assertForbidden();
    }

    public function test_a_user_can_delete_their_own_task(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        $task = Task::factory()->for($project)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/projects/{$project->id}/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_a_user_cannot_delete_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $project = Project::factory()->for($otherUser)->create();
        $task = Task::factory()->for($project)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/projects/{$project->id}/tasks/{$task->id}")
            ->assertForbidden();
    }

    public function test_a_task_url_must_match_its_own_project(): void
    {
        $user = User::factory()->create();
        $projectA = Project::factory()->for($user)->create();
        $projectB = Project::factory()->for($user)->create();
        $task = Task::factory()->for($projectA)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/projects/{$projectB->id}/tasks/{$task->id}")
            ->assertNotFound();
    }
}
