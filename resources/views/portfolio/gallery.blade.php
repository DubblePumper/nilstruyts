<section class="hero" aria-label="Uitgelicht" data-gallery>
    <div class="hero-art" aria-hidden="true">
        <x-picture class="scene intro-scene is-current" src="/images/golden-hour.webp" sizes="(max-width: 600px) 960px, (max-width: 1400px) 1550px, 100vw" :priority="true"/>
        @foreach ($spotlights as $item)
            <x-picture class="scene" :src="$item->image" sizes="(max-width: 600px) 800px, 100vw"/>
        @endforeach
        @if ($showreel && ! $showreel->embed)
            <video data-loop muted playsinline loop preload="none" src="{{ $showreel->url }}"></video>
        @endif
    </div>
    <div class="shell hero-stage">
        <div class="hero-content" aria-live="polite" aria-atomic="true">
            <div class="shot">
                <p class="kicker identity">
                    @if ($settings->brand === 'Nils Truyts Foto/Videografie')
                        Nils Truyts <span>/</span> Filmmaker &amp; editor
                    @else
                        {{ $settings->brand }}
                    @endif
                </p>
                <h2 @class(['compact' => Str::length($settings->tagline) > 30])>
                    @if ($settings->tagline === 'Verhalen in beweging.')
                        <span class="line">Verhalen</span> <span class="line">in beweging<span class="period">.</span></span>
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
        @if (! $showreel && $spotlights->isNotEmpty())
            <button type="button" class="play-montage" data-open-montage aria-label="Speel montage van sfeerbeelden" aria-haspopup="dialog" aria-controls="montage" hidden>
                <svg class="orbit" viewBox="0 0 120 120" aria-hidden="true">
                    <defs><path id="play-orbit" d="M60 60m-49 0a49 49 0 1 1 98 0a49 49 0 1 1 -98 0"/></defs>
                    <text><textPath href="#play-orbit" textLength="307">SPEEL MONTAGE • SPEEL MONTAGE • </textPath></text>
                </svg>
                <span><x-icon name="play"/></span>
            </button>
        @endif
        @if ($spotlights->isNotEmpty())
            <div class="reel-controls" hidden>
                <div class="transport">
                    <button class="circle" type="button" data-prev aria-label="Vorig beeld"><x-icon name="arrow" class="rotate-180"/></button>
                    <button class="circle" type="button" data-next aria-label="Volgend beeld"><x-icon name="arrow"/></button>
                </div>
                <div class="counter" aria-hidden="true"><span data-counter>01</span> / 0{{ $spotlights->count() + 1 }}</div>
                <div class="ruler">
                    <span class="ruler-ticks"></span>
                    <span class="ruler-head"></span>
                    <input type="range" min="0" max="{{ $spotlights->count() }}" value="0" step="1"
                           aria-label="Blader door de filmstrook" aria-valuetext="Introductie">
                </div>
                <div class="strip" role="group" aria-label="Kies een beeld">
                    <button aria-pressed="true" aria-label="Introductie" type="button">
                        <x-picture src="/images/golden-hour.webp" sizes="110px"/>
                    </button>
                    @foreach ($spotlights as $item)
                        <button aria-pressed="false" aria-label="{{ $item->title }}" type="button">
                            <x-picture :src="$item->image" sizes="110px"/>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
