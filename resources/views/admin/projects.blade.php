@extends('admin.layout', ['title' => 'Projecten'])

@section('action')
    <a class="button" href="{{ route('admin.projects.create') }}"><span aria-hidden="true">＋</span> Nieuw project</a>
@endsection

@section('content')
    <div class="grid gap-4">
        @forelse($projects as $project)
            <article class="row">
                @if($project->image)
                    <img src="{{ $project->image }}" width="160" height="90" alt="" loading="lazy" referrerpolicy="no-referrer">
                @endif
                <div class="flex-1 min-w-40">
                    <p class="meta">{{ $project->category }} @if($project->year) · {{ $project->year }} @endif</p>
                    <h2>{{ $project->title }}</h2>
                    <p class="status">{{ $project->is_published ? 'Gepubliceerd' : 'Concept' }}</p>
                </div>
                <div class="flex items-center gap-5">
                    @if($project->is_published)
                        <a class="link" href="{{ route('projects.show', $project->slug) }}">Bekijk<span class="sr-only"> {{ $project->title }}</span> <span aria-hidden="true">↗</span></a>
                    @endif
                    <a class="button secondary" href="{{ route('admin.projects.edit', $project) }}">Bewerken<span class="sr-only"> {{ $project->title }}</span></a>
                </div>
            </article>
        @empty
            <p class="panel">Nog geen projecten. Voeg je eerste project toe en kies wanneer je het publiceert.</p>
        @endforelse
    </div>
    @include('admin.pages', ['items' => $projects])
@endsection
