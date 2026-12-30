@extends('portfolio.layout')

@section('content')
<article id="project" class="shell detail">
    <a class="back" href="{{ route('home') }}#portfolio"><x-icon name="arrow" class="rotate-180"/> Alle projecten</a>
    <p class="kicker">{{ $project->category }} @if($project->year)<span>/</span>{{ $project->year }}@endif</p>
    <h1><x-title-text :text="$project->title" :append-period="true"/></h1>
    <div @class(['project-notes', 'two-col' => $video || $project->image || $project->gallery])>
        <section>
            <h2>Over het project<span class="period">.</span></h2>
            <p class="body-copy">{{ $project->description }}</p>
            <dl>
                <dt>Mijn rol</dt>
                <dd>{{ $project->role }}</dd>
                @if($project->status)
                    <dt>Projectstatus</dt>
                    <dd>{{ $project->status }}</dd>
                @endif
            </dl>
            <a class="text-link" href="{{ route('home') }}#contact">Samenwerken <x-icon name="external"/></a>
        </section>
        @if($video)
            <div>
                <x-player :video="$video" :title="$project->title" :poster="$project->coverImage()"/>
            </div>
        @elseif ($project->image)
            <figure>
                <div class="project-frame">
                    <x-picture class="player" :src="$project->image" :alt="$shareAlt" :priority="true"/>
                    <button class="circle" type="button" aria-label="Beeld vergroten" aria-haspopup="dialog" aria-controls="still" data-enlarge hidden><x-icon name="expand"/></button>
                </div>
                <dialog id="still" aria-labelledby="still-title">
                    <div class="still-caption">
                        <p id="still-title"><x-title-text :text="$project->title"/></p>
                        <button class="circle" type="button" aria-label="Beeld sluiten" autofocus><x-icon name="close"/></button>
                    </div>
                    <x-picture :src="$project->image" :alt="$shareAlt"/>
                </dialog>
                @if (str_starts_with($project->image, '/images/'))
                    <figcaption class="muted mt-2 text-sm">Gegenereerd sfeerbeeld ter illustratie.</figcaption>
                @endif
            </figure>
        @endif
        @if ($project->gallery)
            <section aria-labelledby="gallery-title" @class(['project-gallery min-w-0', 'col-span-full' => $video || $project->image])>
                <h2 id="gallery-title" class="mb-6">Foto’s<span class="period">.</span></h2>
                <div class="flex overflow-x-auto snap-x snap-mandatory motion-safe:scroll-smooth">
                    @foreach($project->gallery as $photo)
                        <figure id="foto-{{ $loop->iteration }}" tabindex="-1" class="w-full shrink-0 snap-start">
                            <x-picture :src="$photo['url']" :alt="$photo['alt'] ?: $project->title.' · foto '.$loop->iteration"/>
                            <figcaption class="flex justify-center items-center gap-2 sm:gap-5 p-3">
                                @if ($loop->count > 1)
                                    <a class="circle" href="#foto-{{ $loop->first ? $loop->count : $loop->iteration - 1 }}" aria-label="Vorige foto"><x-icon name="arrow" class="rotate-180"/></a>
                                    <span>Foto {{ $loop->iteration }} van {{ $loop->count }}</span>
                                    <a class="circle" href="#foto-{{ $loop->last ? 1 : $loop->iteration + 1 }}" aria-label="Volgende foto"><x-icon name="arrow"/></a>
                                @endif
                                <a class="circle" href="{{ $photo['url'] }}" aria-label="Foto {{ $loop->iteration }} op ware grootte openen"><x-icon name="expand"/></a>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
    @if ($next)
        <a class="next-work" href="{{ route('projects.show', $next->slug) }}">
            <span class="kicker">Volgend project</span>
            <span><span><x-title-text :text="$next->title"/></span> <x-icon name="arrow"/></span>
        </a>
    @endif
</article>
@endsection
