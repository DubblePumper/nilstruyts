<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SavePortfolioImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveProjectRequest;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectController extends Controller
{
    private const int PER_PAGE = 12;

    public function __construct(private readonly SavePortfolioImages $images) {}

    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::inDisplayOrder()->paginate(self::PER_PAGE),
        ]);
    }

    public function move(MoveProjectRequest $request, Project $project): RedirectResponse
    {
        $position = $request->integer('position');
        $project->moveToPosition($position);
        $page = intdiv($position - 1, self::PER_PAGE) + 1;

        return to_route('admin.index', $page > 1 ? ['page' => $page] : [])
            ->withFragment('project-'.$project->id)
            ->with('status', $project->title.' staat op plaats '.$position.'.');
    }

    public function create(): View
    {
        return $this->edit(new Project);
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', [
            'project' => $project,
            'categories' => Category::query()->orderBy('id')->pluck('name'),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        return $this->update($request, new Project);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $this->images->handle($project, $request->validated());

        return to_route('admin.index')->with('status', $project->is_published ? 'Project gepubliceerd.' : 'Opgeslagen als concept.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();
        $this->images->removeUpload($project->image);
        foreach ($project->gallery as $photo) {
            $this->images->removeUpload($photo['url']);
        }

        return to_route('admin.index')->with('status', 'Project verwijderd.');
    }
}
