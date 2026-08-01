<?php

namespace App\Console\Commands;

use App\Enums\TaskStatus;
use App\Jobs\NotifyOverdueTask;
use App\Models\Task;
use Illuminate\Console\Command;

class MarkOverdueTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:mark-overdue-tasks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch overdue-task notifications for tasks that just passed their due date';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $tasks = Task::query()
            ->where('status', '!=', TaskStatus::Done)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now())
            ->whereNull('overdue_notified_at')
            ->get();

        foreach ($tasks as $task) {
            NotifyOverdueTask::dispatch($task);
        }

        $this->info("Dispatched overdue notifications for {$tasks->count()} task(s).");

        return self::SUCCESS;
    }
}
