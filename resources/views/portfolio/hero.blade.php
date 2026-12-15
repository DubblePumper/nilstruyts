<section class="hero" aria-labelledby="headline">
    @if ($showreel && ! $showreel->embed)
        <video data-loop muted playsinline loop preload="none" src="{{ $showreel->url }}" aria-hidden="true"></video>
    @endif
    <div class="shell hero-stage">
        <div class="hero-copy">
            <p class="kicker">Foto • Video • Film • Liveproductie</p>
            <h1 id="headline" @class(['compact' => Str::length($settings->tagline) > 30])>{{ $settings->tagline }}</h1>
            <p class="lede">{{ $settings->intro }}</p>
            <div class="flex flex-wrap items-center gap-3">
                <a href="#portfolio" class="pill">Bekijk mijn werk <x-icon name="arrow" class="rotate-90"/></a>
                @if ($showreel)
                    <a class="play-link" href="#showreel"><x-icon name="play"/> Showreel</a>
                    @if (! $showreel->embed)
                        <button type="button" class="circle" data-loop-toggle aria-label="Achtergrondvideo afspelen" hidden>
                            <x-icon name="play"/><x-icon name="pause"/>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
</section>
