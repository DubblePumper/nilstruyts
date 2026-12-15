@extends('portfolio.layout')

@section('content')
@include('portfolio.hero')
@if (! $showreel && $spotlights->isNotEmpty())
    @include('portfolio.montage')
@endif
@if ($showreel)
    <section id="showreel" class="shell block-section">
        <h2>Showreel<span class="period">.</span></h2>
        <x-player :video="$showreel" title="Showreel" poster="/logo.webp"/>
    </section>
@endif
<section class="shell block-section" id="portfolio">
    <div class="section-top">
        <div>
            <p class="kicker">01 / Geselecteerd werk</p>
            <h2>Mijn portfolio.</h2>
        </div>
        @if ($categories->isNotEmpty())
            <div class="work-controls">
                <nav class="filters" aria-label="Filter projecten">
                    <a href="{{ route('home') }}#portfolio" @if($category === null) aria-current="true" @endif>Alles</a>
                    @foreach ($categories as $label)
                        <a href="{{ route('home', ['categorie' => $label]) }}#portfolio" @if($category === $label) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="view-mode" role="group" aria-label="Projectweergave" hidden>
                    <button aria-pressed="true" type="button" data-mode="grid" aria-label="Raster"><x-icon name="grid"/></button>
                    <button aria-pressed="false" type="button" data-mode="list" aria-label="Lijst"><x-icon name="list"/></button>
                </div>
            </div>
        @endif
    </div>
    @if (! $showreel && $spotlights->isNotEmpty())
        <button type="button" class="play-link" data-open-montage aria-haspopup="dialog" aria-controls="montage" hidden>
            <x-icon name="play"/> Bekijk fotomontage
        </button>
    @endif
    <div data-results>
        <p class="sr-only" role="status">{{ $projects->total() }} {{ $projects->total() === 1 ? 'project' : 'projecten' }} {{ $category }}</p>
        <div class="projects grid gap-x-5 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($projects as $item)
                <a href="{{ route('projects.show', $item->slug) }}" class="work">
                    <div class="cover">
                        <x-picture :src="$item->image" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 90vw"/>
                        <span class="type">{{ $item->category }}</span>
                        <span class="finder" aria-hidden="true"></span>
                        <span class="circle"><x-icon :name="$item->video ? 'play' : 'external'"/></span>
                    </div>
                    <div class="work-meta">
                        <h3>{{ $item->title }}</h3>
                        <p>{{ $item->role }} @if ($item->year) · {{ $item->year }} @endif</p>
                    </div>
                    <span class="list-category">{{ $item->category }}</span>
                    <x-icon name="external" class="list-arrow"/>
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
        <p class="kicker">02 / Wat ik doe</p>
        <h2>Diensten.</h2>
    </div>
    <div class="services">
        @forelse ($services as $service)
            <details id="dienst-{{ $service->id }}" @if($loop->first) open @endif>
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
<section id="over" @class(['shell block-section items-center', 'two-col' => $settings->portrait])>
    <div>
        <p class="kicker">03 / Achter de camera</p>
        <h2>Over mij.</h2>
        <p class="body-copy">{{ $settings->about }}</p>
        <a class="text-link" href="#contact">Neem contact op <x-icon name="external"/></a>
    </div>
    @if ($settings->portrait)
        <div class="about-art">
            <img src="{{ $settings->portrait }}" alt="Nils Truyts" width="760" height="880" loading="lazy">
        </div>
    @endif
</section>
@include('portfolio.contact')
<nav aria-label="Hoofdstukken" class="chapters" hidden>
    <div class="ruler-track" aria-hidden="true"><span></span></div>
    @foreach (['top' => 'Home', 'portfolio' => 'Portfolio', 'diensten' => 'Diensten', 'over' => 'Over mij', 'contact' => 'Contact'] as $section => $caption)
        <a href="#{{ $section }}" aria-label="Ga naar {{ $caption }}">
            <span>{{ $caption }}</span><b aria-hidden="true">0{{ $loop->index }}</b>
        </a>
    @endforeach
</nav>
@endsection
