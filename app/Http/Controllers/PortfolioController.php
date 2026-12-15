<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Video;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $settings = Setting::current();
        $categories = Project::published()->distinct()->orderBy('category')->pluck('category');
        $category = $request->query('categorie');
        abort_if($category !== null && ! $categories->containsStrict($category), 404);

        $projects = Project::published()
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->orderBy('id')->paginate(12)->appends(['categorie' => $category])->fragment('portfolio');

        return view('portfolio.home', [
            'settings' => $settings,
            'title' => $settings->brand.' — '.$settings->tagline,
            'description' => $settings->intro,
            'canonical' => route('home', $projects->currentPage() > 1 ? ['page' => $projects->currentPage()] : []),
            'category' => $category,
            'categories' => $categories,
            'projects' => $projects,
            'spotlights' => Project::published()->whereNotNull('image')->orderBy('id')->limit(3)->get(),
            'services' => Service::orderBy('id')->get(),
            'showreel' => Video::from($settings->showreel),
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'Person',
                'name' => 'Nils Truyts',
                'url' => route('home'),
                'description' => $settings->about,
            ],
        ]);
    }

    public function show(Project $project): View
    {
        abort_unless($project->is_published, 404);
        $settings = Setting::current();
        $next = Project::published()->where('id', '>', $project->id)->orderBy('id')->first()
            ?? Project::published()->where('id', '<', $project->id)->orderBy('id')->first();

        return view('portfolio.project', [
            'title' => $project->title.' — '.$settings->brand,
            'description' => $project->description,
            'canonical' => route('projects.show', $project->slug),
            'settings' => $settings,
            'project' => $project,
            'image' => $project->image,
            'video' => Video::from($project->video),
            'next' => $next,
        ]);
    }

    public function privacy(): View
    {
        $settings = Setting::current();

        return view('portfolio.privacy', [
            'title' => 'Privacy — '.$settings->brand,
            'description' => 'Hoe Nils Truyts omgaat met je contactgegevens, cookies en externe video’s.',
            'canonical' => route('privacy'),
            'settings' => $settings,
        ]);
    }

    public function sitemap(): Response
    {
        return response()->view('portfolio.sitemap', [
            'projects' => Project::published()->select(['id', 'slug'])->lazyById(),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /beheer\nDisallow: /up\nSitemap: ".route('sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
