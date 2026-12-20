@extends('admin.layout', ['title' => 'Projecten'])

@section('action')
    <div class="flex flex-wrap items-center gap-4">
        <a class="button secondary" href="{{ route('admin.categories.index') }}">Categorieën beheren</a>
        <a class="button" href="{{ route('admin.projects.create') }}"><x-icon name="plus"/> Nieuw project</a>
    </div>
@endsection

@section('content')
    @if($projects->total() > 1)
        <p class="meta mb-5" id="position">
            <span data-drag-hint hidden>Sleep een project met de greep links of gebruik de pijlen.</span>
            <span data-button-hint>Gebruik de pijlen om projecten te verplaatsen.</span>
            De volgorde wordt meteen opgeslagen. Bezoekers zien alleen gepubliceerde projecten.
        </p>
    @endif
    <div class="records" data-project-list>
        @forelse($projects as $project)
            @php($position = $projects->firstItem() + $loop->index)
            <article class="project-row" id="project-{{ $project->id }}" tabindex="-1" data-position="{{ $position }}" aria-labelledby="title-{{ $project->id }}">
                <div class="project-rank">
                    <span class="sr-only">Plaats </span>{{ $position }}
                    <span data-drag-handle hidden aria-hidden="true" title="Slepen om te verplaatsen">
                        <x-icon name="grip"/>
                    </span>
                </div>
                <div class="project-summary">
                    @if($project->coverImage())
                        <div class="still"><img src="{{ $project->coverImage() }}" width="320" height="180" alt="" loading="lazy" referrerpolicy="no-referrer"></div>
                    @else
                        <div class="still"><x-icon name="camera"/><span>Geen beeld</span></div>
                    @endif
                    <div class="min-w-0">
                        <p class="meta">{{ $project->category }} @if($project->year) · {{ $project->year }} @endif</p>
                        <h2 id="title-{{ $project->id }}">{{ $project->title }}</h2>
                        <p @class(['status', 'published' => $project->is_published])>{{ $project->is_published ? 'Gepubliceerd' : 'Concept' }}</p>
                    </div>
                </div>
                <div class="project-tools">
                    @if($projects->total() > 1)
                        <form class="project-controls" method="post" action="{{ route('admin.projects.move', $project) }}" aria-label="Volgorde van {{ $project->title }}">
                            @csrf
                            @method('PATCH')
                            <button name="position" value="1" @disabled($position === 1) title="Bovenaan zetten" aria-label="{{ $project->title }} bovenaan zetten">
                                <x-icon name="to-top"/>
                            </button>
                            <button name="position" value="{{ $position - 1 }}" @disabled($position === 1) title="Omhoog" aria-label="{{ $project->title }} omhoog">
                                <x-icon name="arrow" class="-rotate-90"/>
                            </button>
                            <button name="position" value="{{ $position + 1 }}" @disabled($position === $projects->total()) title="Omlaag" aria-label="{{ $project->title }} omlaag">
                                <x-icon name="arrow" class="rotate-90"/>
                            </button>
                            <button hidden name="position" data-drop>Verplaatsen</button>
                        </form>
                    @endif
                    <div class="flex items-center gap-3 sm:gap-5">
                        @if($project->is_published)
                            <a class="link" href="{{ route('projects.show', $project->slug) }}">Bekijk<span class="sr-only"> {{ $project->title }}</span> <x-icon name="external"/></a>
                        @endif
                        <a class="link" href="{{ route('admin.projects.edit', $project) }}">Bewerken<span class="sr-only"> {{ $project->title }}</span></a>
                    </div>
                </div>
            </article>
        @empty
            <p class="panel">Nog geen projecten. Voeg je eerste project toe en kies wanneer je het publiceert.</p>
        @endforelse
    </div>
    @include('admin.partials.pages', ['items' => $projects])
@endsection
