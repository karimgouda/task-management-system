<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\ListTaskRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Display a listing of the project's tasks, with optional status/priority/search filters.
     */
    public function index(ListTaskRequest $request, Project $project)
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        return TaskResource::collection(
            $this->tasks->paginate($project, $filters, $perPage)
        );
    }

    /**
     * Store a newly created task under the given project.
     */
    public function store(StoreTaskRequest $request, Project $project)
    {
        $task = $this->tasks->create($project, $request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified task.
     */
    public function show(Project $project, Task $task)
    {
        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Project $project, Task $task)
    {
        $task = $this->tasks->update($task, $request->validated());

        return new TaskResource($task);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Project $project, Task $task)
    {
        $this->authorize('delete', $task);

        $this->tasks->delete($task);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
