<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Support\PortfolioMetadata;
use App\Support\Video;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    private const int PER_PAGE = 12;

    public function index(Request $request): View
    {
        $settings = Setting::current();
        $categories = Category::query()->where('show_when_empty', true)
            ->orWhereHas('projects', fn ($query) => $query->published())
            ->orderBy('id')->pluck('name');
        $category = $request->query('categorie');
        abort_if($category !== null && ! $categories->containsStrict($category), 404);
        $number = filter_var($request->query('page', 1), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, self::PER_PAGE)],
        ]);
        abort_if($number === false, 404);

        $projects = Project::published()
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->inDisplayOrder()->paginate(self::PER_PAGE, page: $number)->appends(['categorie' => $category])->fragment('portfolio');
        abort_if($number > $projects->lastPage(), 404);
        $services = Service::inDisplayOrder()->get();

        return view('portfolio.home', [
            ...(new PortfolioMetadata($settings))->portfolio($projects, $services, $category),
            'category' => $category,
            'categories' => $categories,
            'projects' => $projects,
            'spotlights' => Project::published()->whereNotNull('image')->whereNotLike('image', '/images/%')
                ->inDisplayOrder()->limit(3)->get(),
            'services' => $services,
            'showreel' => Video::from($settings->showreel),
        ]);
    }

    public function show(Project $project): View
    {
        abort_unless($project->is_published, 404);
        $settings = Setting::current();
        $next = Project::published()->where('sort_order', '>', $project->sort_order)->inDisplayOrder()->first()
            ?? Project::published()->whereKeyNot($project->id)->inDisplayOrder()->first();

        return view('portfolio.project', [
            ...(new PortfolioMetadata($settings))->project($project),
            'project' => $project,
            'video' => Video::from($project->video),
            'next' => $next,
        ]);
    }

    public function privacy(): View
    {
        return view('portfolio.privacy', (new PortfolioMetadata(Setting::current()))->privacy());
    }

    public function sitemap(): Response
    {
        return response()->view('portfolio.sitemap', [
            'pages' => (int) ceil(Project::published()->count() / self::PER_PAGE),
            'projects' => Project::published()->select(['id', 'slug', 'updated_at'])->lazyById(),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /beheer\nDisallow: /up\nSitemap: ".route('sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
