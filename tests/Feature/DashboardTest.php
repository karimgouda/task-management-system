<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_totals_scoped_to_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $activeProject = Project::factory()->for($user)->active()->create();
        Project::factory()->for($user)->archived()->create();

        Task::factory(2)->for($activeProject)->done()->create();
        Task::factory(1)->for($activeProject)->todo()->create(['due_date' => now()->addWeek()]);
        Task::factory(1)->for($activeProject)->todo()->create(['due_date' => now()->subWeek()]);

        // Another user's data must not leak into the totals.
        $otherUser = User::factory()->create();
        $otherProject = Project::factory()->for($otherUser)->active()->create();
        Task::factory(5)->for($otherProject)->create();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/dashboard');

        $response->assertOk()->assertJson([
            'data' => [
                'total_projects' => 2,
                'active_projects' => 1,
                'total_tasks' => 4,
                'completed_tasks' => 2,
                'pending_tasks' => 2,
                'overdue_tasks' => 1,
            ],
        ]);
    }
}
