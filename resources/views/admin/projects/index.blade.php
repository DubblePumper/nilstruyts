@extends('admin.layout', ['title' => 'Projecten'])

@section('action')
    <a class="button" href="{{ route('admin.projects.create') }}"><x-icon name="plus"/> Nieuw project</a>
@endsection

@section('content')
    <div class="records">
        @forelse($projects as $project)
            <article class="row">
                @if($project->image)
                    <div class="still"><img src="{{ $project->image }}" width="320" height="180" alt="" loading="lazy" referrerpolicy="no-referrer"></div>
                @else
                    <div class="still"><x-icon name="camera"/><span>Geen beeld</span></div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="meta">{{ $project->category }} @if($project->year) · {{ $project->year }} @endif</p>
                    <h2>{{ $project->title }}</h2>
                    <p @class(['status', 'published' => $project->is_published])>{{ $project->is_published ? 'Gepubliceerd' : 'Concept' }}</p>
                </div>
                <div class="row-actions">
                    @if($project->is_published)
                        <a class="link" href="{{ route('projects.show', $project->slug) }}">Bekijk<span class="sr-only"> {{ $project->title }}</span> <x-icon name="external"/></a>
                    @endif
                    <a class="button secondary" href="{{ route('admin.projects.edit', $project) }}">Bewerken<span class="sr-only"> {{ $project->title }}</span></a>
                </div>
            </article>
        @empty
            <p class="panel">Nog geen projecten. Voeg je eerste project toe en kies wanneer je het publiceert.</p>
        @endforelse
    </div>
    @include('admin.partials.pages', ['items' => $projects])
@endsection
