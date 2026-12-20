<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SavePortfolioImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly SavePortfolioImages $images) {}

    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::query()->latest('id')->paginate(12),
        ]);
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
