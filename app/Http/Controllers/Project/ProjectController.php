<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\ChangeProjectStatusRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Organization\Employee;
use App\Models\Project\Project;
use App\Policies\ProjectPolicy;
use App\Services\Project\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function __construct(
        private ProjectService $projectService,
        private ProjectPolicy $projectPolicy
    ) {
    }

    /**
     * Display project listing.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Project::class);

        $projects = $this->projectPolicy
            ->visibleProjects($request->user())
            ->with(['projectManager', 'creator'])
            ->orderByDesc('created_at')
            ->paginate(15);

        if ($this->wantsJson($request)) {
            return response()->json($projects);
        }

        return view('projects.index', compact('projects'));
    }

    /**
     * Show project creation form.
     */
    public function create(Request $request)
    {
        Gate::authorize('create', Project::class);

        $projectManagers = $this->activeProjectManagers();

        if ($this->wantsJson($request)) {
            return response()->json([
                'data' => [
                    'project_managers' => $projectManagers,
                ],
            ]);
        }

        return view('projects.create', compact('projectManagers'));
    }

    /**
     * Store a new project.
     */
    public function store(StoreProjectRequest $request)
    {
        Gate::authorize('create', Project::class);

        $project = $this->projectService->create(
            $request->validated(),
            (int) Auth::id()
        );

        if ($this->wantsJson($request)) {
            return response()->json([
                'message' => 'Project berhasil dibuat.',
                'data' => $project,
            ], 201);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project berhasil dibuat.');
    }

    /**
     * Display project detail.
     */
    public function show(Request $request, Project $project)
    {
        Gate::authorize('view', $project);

        $project->load([
            'projectManager',
            'creator',
            'milestones',
        ]);

        if ($this->wantsJson($request)) {
            return response()->json([
                'data' => $project,
            ]);
        }

        return view('projects.show', compact('project'));
    }

    /**
     * Show project editing form.
     */
    public function edit(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $project->load([
            'projectManager',
            'creator',
        ]);

        $projectManagers = $this->activeProjectManagers();

        if ($this->wantsJson($request)) {
            return response()->json([
                'data' => [
                    'project' => $project,
                    'project_managers' => $projectManagers,
                ],
            ]);
        }

        return view(
            'projects.edit',
            compact('project', 'projectManagers')
        );
    }

    /**
     * Update an existing project.
     */
    public function update(
        UpdateProjectRequest $request,
        Project $project
    ) {
        Gate::authorize('update', $project);

        $updatedProject = $this->projectService->update(
            (int) $project->id,
            $request->validated(),
            (int) Auth::id()
        );

        if ($this->wantsJson($request)) {
            return response()->json([
                'message' => 'Project berhasil diperbarui.',
                'data' => $updatedProject,
            ]);
        }

        return redirect()
            ->route('projects.show', $updatedProject)
            ->with('success', 'Project berhasil diperbarui.');
    }

    /**
     * Change project lifecycle status.
     */
    public function changeStatus(
        ChangeProjectStatusRequest $request,
        Project $project
    ) {
        Gate::authorize('close', $project);

        $updatedProject = $this->projectService->transitionStatus(
            (int) $project->id,
            $request->validated('status'),
            (int) Auth::id()
        );

        if ($this->wantsJson($request)) {
            return response()->json([
                'message' => 'Status project berhasil diperbarui.',
                'data' => $updatedProject,
            ]);
        }

        return redirect()
            ->route('projects.show', $updatedProject)
            ->with('success', 'Status project berhasil diperbarui.');
    }

    /**
     * Get active employees eligible as Project Manager.
     */
    private function activeProjectManagers()
    {
        return Employee::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'employee_code',
                'name',
                'position',
            ]);
    }

    /**
     * Determine whether the request expects a JSON response.
     */
    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('api/*');
    }
}
