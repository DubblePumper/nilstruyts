<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}/</loc></url>
    @for ($number = 2; $number <= $pages; $number++)
        <url><loc>{{ route('home', ['page' => $number]) }}</loc></url>
    @endfor
    <url><loc>{{ route('privacy') }}</loc></url>
    @foreach ($projects as $project)
        <url>
            <loc>{{ route('projects.show', $project->slug) }}</loc>
            @if ($project->updated_at)
                <lastmod>{{ $project->updated_at->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach
</urlset>
