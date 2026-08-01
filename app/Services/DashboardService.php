<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;

class DashboardService
{
    /**
     * @return array<string, int>
     */
    public function summary(User $user): array
    {
        $projectIds = $user->projects()->pluck('id');

        $tasks = Task::whereIn('project_id', $projectIds);

        return [
            'total_projects' => $projectIds->count(),
            'active_projects' => $user->projects()->where('status', ProjectStatus::Active)->count(),
            'total_tasks' => (clone $tasks)->count(),
            'completed_tasks' => (clone $tasks)->where('status', TaskStatus::Done)->count(),
            'pending_tasks' => (clone $tasks)->whereIn('status', [TaskStatus::Todo, TaskStatus::InProgress])->count(),
            'overdue_tasks' => (clone $tasks)
                ->where('status', '!=', TaskStatus::Done)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now())
                ->count(),
        ];
    }
}
