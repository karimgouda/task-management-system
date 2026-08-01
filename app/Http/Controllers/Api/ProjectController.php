<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    /**
     * Display a listing of the authenticated user's projects.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 15);

        return ProjectResource::collection(
            $this->projects->paginate($request->user(), $perPage)
        );
    }

    /**
     * Store a newly created project.
     */
    public function store(StoreProjectRequest $request)
    {
        $project = $this->projects->create($request->user(), $request->validated());

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified project.
     */
    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        return new ProjectResource($project->loadCount('tasks'));
    }

    /**
     * Update the specified project.
     */
    public function update(UpdateProjectRequest $request, Project $project)
    {
        $project = $this->projects->update($project, $request->validated());

        return new ProjectResource($project);
    }

    /**
     * Remove the specified project (soft delete, cascades to its tasks).
     */
    public function destroy(Request $request, Project $project)
    {
        $this->authorize('delete', $project);

        $this->projects->delete($project);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
