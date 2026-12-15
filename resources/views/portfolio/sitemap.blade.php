<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('privacy') }}</loc></url>
    @foreach ($projects as $project)
        <url><loc>{{ route('projects.show', $project->slug) }}</loc></url>
    @endforeach
</urlset>
