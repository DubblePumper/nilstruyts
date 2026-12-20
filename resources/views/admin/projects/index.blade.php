@extends('admin.layout', ['title' => 'Projecten'])

@section('action')
    <div class="flex flex-wrap items-center gap-4">
        <a class="button secondary" href="{{ route('admin.categories.index') }}">Categorieën beheren</a>
        <a class="button" href="{{ route('admin.projects.create') }}"><x-icon name="plus"/> Nieuw project</a>
    </div>
@endsection

@section('content')
    <div class="records">
        @forelse($projects as $project)
            <article class="row">
                @if($project->coverImage())
                    <div class="still"><img src="{{ $project->coverImage() }}" width="320" height="180" alt="" loading="lazy" referrerpolicy="no-referrer"></div>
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
