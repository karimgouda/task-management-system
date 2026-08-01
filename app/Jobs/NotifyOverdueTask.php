<?php

namespace App\Jobs;

use App\Models\Task;
use App\Notifications\OverdueTaskNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyOverdueTask implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Task $task) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Guard against a race with another dispatch of the same task.
        if ($this->task->overdue_notified_at !== null) {
            return;
        }

        $this->task->loadMissing('project.user');
        $this->task->project->user->notify(new OverdueTaskNotification($this->task));

        $this->task->forceFill(['overdue_notified_at' => now()])->save();
    }
}
