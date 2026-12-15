@extends('layout')

@section('content')
<h1 class="sr-only">{{ $settings->brand }}</h1>
<section class="hero" aria-label="Uitgelicht" data-gallery>
    <div class="hero-art" aria-hidden="true">
        <x-picture class="scene intro-scene is-current" src="/images/hero.webp" sizes="(max-width: 800px) 1150px, 100vw" :priority="true"/>
        @foreach ($spotlights as $item)
            <x-picture class="scene" :src="$item->image"/>
        @endforeach
        @if ($showreel && ! $showreel->embed)
            <video data-loop muted playsinline loop preload="none" src="{{ $showreel->url }}"></video>
        @endif
    </div>
    <div class="shell hero-stage">
        <div class="hero-content" aria-live="polite" aria-atomic="true">
            <div class="shot">
                <p class="kicker">
                    @if ($settings->brand === 'Nils Truyts Foto/Videografie')
                        Nils Truyts <span>/</span> Foto &amp; videografie
                    @else
                        {{ $settings->brand }}
                    @endif
                </p>
                <h2 @class(['compact' => Str::length($settings->tagline) > 30])>
                    @if ($settings->tagline === 'Verhalen in beweging.')
                        Verhalen<br>in beweging<span class="period">.</span>
                    @else
                        {{ $settings->tagline }}
                    @endif
                </h2>
                <p class="lede">{{ $settings->intro }}</p>
                <div class="flex flex-wrap items-center gap-x-7 gap-y-4">
                    <a href="#portfolio" class="pill">Bekijk mijn werk <x-icon name="arrow" class="rotate-90"/></a>
                    @if ($showreel)
                        <a class="play-link" href="#showreel"><span class="circle"><x-icon name="play"/></span> Showreel</a>
                        @if (! $showreel->embed)
                            <button type="button" class="circle" data-loop-toggle aria-label="Achtergrondvideo afspelen" hidden>
                                <x-icon name="play"/><x-icon name="pause"/>
                            </button>
                        @endif
                    @endif
                </div>
            </div>
            @foreach ($spotlights as $item)
                <div class="shot" hidden>
                    <p class="kicker">{{ $item->category }} @if($item->year)<span>/</span> {{ $item->year }}@endif</p>
                    <h2 @class(['compact' => Str::length($item->title) > 24])>{{ $item->title }}<span class="period">.</span></h2>
                    <p class="lede">{{ $item->role }} @if ($item->status) · {{ $item->status }} @endif</p>
                    <a href="{{ route('projects.show', $item->slug) }}" class="pill">Bekijk project <x-icon name="external"/></a>
                </div>
            @endforeach
        </div>
        @if ($spotlights->isNotEmpty())
            <div class="reel-controls" hidden>
                <div class="transport">
                    <button class="circle" type="button" data-prev aria-label="Vorig beeld"><x-icon name="arrow" class="rotate-180"/></button>
                    <button class="circle" type="button" data-next aria-label="Volgend beeld"><x-icon name="arrow"/></button>
                    <div class="counter" aria-hidden="true">
                        <span data-counter>01</span>
                        <div class="track">
                            @for ($i = 0; $i <= $spotlights->count(); $i++)
                                <span @class(['is-current' => $i === 0])></span>
                            @endfor
                        </div>
                        <span>0{{ 1 + $spotlights->count() }}</span>
                    </div>
                </div>
                <div class="strip" role="group" aria-label="Kies een beeld">
                    <button aria-pressed="true" aria-label="Introductie" type="button">
                        <x-picture src="/images/hero.webp" sizes="105px"/>
                    </button>
                    @foreach ($spotlights as $item)
                        <button aria-pressed="false" aria-label="{{ $item->title }}" type="button">
                            <x-picture :src="$item->image" sizes="105px"/>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@if ($showreel)
    <section id="showreel" class="shell block-section">
        <h2>Showreel<span class="period">.</span></h2>
        <x-player :video="$showreel" title="Showreel" poster="/images/hero.webp"/>
    </section>
@endif
<section class="shell block-section" id="portfolio">
    <div class="section-top">
        <div>
            <p class="kicker">Portfolio</p>
            <h2>Geselecteerd werk<span class="period">.</span></h2>
        </div>
        @if ($categories->isNotEmpty())
            <nav class="filters" aria-label="Filter projecten">
                <a href="{{ route('home') }}#portfolio" @if($category === null) aria-current="true" @endif>Alles</a>
                @foreach ($categories as $label)
                    <a href="{{ route('home', ['categorie' => $label]) }}#portfolio" @if($category === $label) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </div>
    <div data-results>
        <p class="sr-only" role="status">{{ $projects->total() }} {{ $projects->total() === 1 ? 'project' : 'projecten' }} {{ $category }}</p>
        <div class="projects grid gap-x-5 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($projects as $item)
                <a href="{{ route('projects.show', $item->slug) }}" class="work">
                    <div class="cover">
                        <x-picture :src="$item->image" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 90vw"/>
                        <span class="type">{{ $item->category }}</span>
                        <span class="circle"><x-icon :name="$item->video ? 'play' : 'external'"/></span>
                    </div>
                    <h3>{{ $item->title }}</h3>
                    <p>{{ $item->role }} @if ($item->year) · {{ $item->year }} @endif</p>
                </a>
            @empty
                <p class="muted col-span-full">Er zijn hier nog geen projecten. <a class="text-link" href="#contact">Vertel me over je idee.</a></p>
            @endforelse
        </div>
        @if($projects->hasPages())
            <nav class="flex flex-wrap gap-5 mt-10" aria-label="Projectpagina’s">
                @if($projects->previousPageUrl())<a class="text-link" href="{{ $projects->previousPageUrl() }}">← Vorige pagina</a>@endif
                @if($projects->nextPageUrl())<a class="text-link" href="{{ $projects->nextPageUrl() }}">Volgende pagina →</a>@endif
            </nav>
        @endif
    </div>
</section>
<section class="shell block-section two-col" id="diensten">
    <div>
        <p class="kicker">Diensten</p>
        <h2>Wat ik doe<span class="period">.</span></h2>
    </div>
    <div class="services">
        @forelse ($services as $service)
            <details @if($loop->first) open @endif>
                <summary>
                    <x-icon :name="['Camerawerk' => 'camera', 'Videomontage' => 'cut', 'Liveproductie' => 'live'][$service->title] ?? 'film'"/>
                    {{ $service->title }} <x-icon name="plus"/>
                </summary>
                <p>{{ $service->description }}</p>
            </details>
        @empty
            <a class="text-link" href="#contact">Bespreek je project met mij</a>
        @endforelse
    </div>
</section>
<section class="shell block-section two-col items-center" id="over">
    <div class="about-art">
        @if ($settings->portrait)
            <img src="{{ $settings->portrait }}" alt="Nils Truyts" width="760" height="880" loading="lazy">
        @else
            <img src="/images/lens.webp" alt="" width="960" height="960" loading="lazy">
        @endif
    </div>
    <div>
        <p class="kicker">Over mij</p>
        <h2>Achter de camera<span class="period">.</span></h2>
        <p class="body-copy">{{ $settings->about }}</p>
        <a class="text-link" href="#contact">Neem contact op <x-icon name="external"/></a>
    </div>
</section>
@include('partials.contact')
@endsection
