@extends('portfolio.layout')

@section('content')
<article class="shell detail">
    <a class="back" href="{{ route('home') }}#portfolio"><x-icon name="arrow" class="rotate-180"/> Alle projecten</a>
    <p class="kicker">{{ $project->category }} @if($project->year)<span>/</span>{{ $project->year }}@endif</p>
    <h1>{{ $project->title }}<span class="period">.</span></h1>
    @if($video)
        <x-player :video="$video" :title="$project->title" :poster="$project->image"/>
    @else
        <figure>
            <x-picture class="player" :src="$project->image" :priority="true"/>
            @if (! $project->image || str_starts_with($project->image, '/images/'))
                <figcaption class="muted mt-2 text-sm">Gegenereerd sfeerbeeld ter illustratie.</figcaption>
            @endif
        </figure>
    @endif
    <div class="two-col project-notes">
        <dl>
            <dt>Mijn rol</dt>
            <dd>{{ $project->role }}</dd>
            @if($project->status)
                <dt>Projectstatus</dt>
                <dd>{{ $project->status }}</dd>
            @endif
        </dl>
        <div>
            <h2>Over het project<span class="period">.</span></h2>
            <p class="body-copy">{{ $project->description }}</p>
            <a class="text-link" href="{{ route('home') }}#contact">Samenwerken <x-icon name="external"/></a>
        </div>
    </div>
    @if ($next)
        <a class="next-work" href="{{ route('projects.show', $next->slug) }}">
            <span class="kicker">Volgend project</span>
            <span>{{ $next->title }} <x-icon name="arrow"/></span>
        </a>
    @endif
</article>
@endsection
