<section class="hero" aria-labelledby="headline">
    @if ($showreel && ! $showreel->embed)
        <video data-preview muted playsinline loop data-preview-seconds="20" preload="none" aria-hidden="true"></video>
    @endif
    <div class="shell hero-stage">
        <div class="hero-copy">
            <p class="kicker">Foto • Video • Montage • Liveproductie</p>
            <h1 id="headline" @class(['compact' => Str::length($settings->tagline) > 30])><x-title-text :text="$settings->tagline"/></h1>
            <p class="lede">{{ $settings->intro }}</p>
            <div>
                <a href="#portfolio" class="pill">Bekijk mijn werk <x-icon name="arrow" class="rotate-90"/></a>
            </div>
        </div>
        @if ($showreel)
            <div class="hero-reel">
                <a class="reel-link" data-open-showreel href="{{ $showreel->url }}" rel="noreferrer"
                    @if($showreel->embed) aria-describedby="showreel-privacy" @endif>
                    <span class="circle"><x-icon name="play"/></span>
                    <span>Showreel <span class="sr-only">afspelen</span></span>
                </a>
                @if ($showreel->embed)
                    <p id="showreel-privacy">
                        Afspelen via {{ $showreel->provider }} deelt je IP-adres en browsergegevens met die dienst.
                        <a href="{{ route('privacy') }}">Meer uitleg</a>
                    </p>
                @else
                    <button class="play-link" type="button" data-toggle-preview hidden>
                        <x-icon name="pause"/><x-icon name="play"/><span>Voorbeeld pauzeren</span>
                    </button>
                @endif
            </div>
        @endif
    </div>
</section>
@if ($showreel)
    <dialog id="showreel" class="montage" aria-labelledby="showreel-title">
        <div class="showreel-screen">
            <div class="montage-bar">
                <p id="showreel-title" class="montage-label">Showreel</p>
                <button class="montage-close" type="button" data-close-showreel autofocus>Sluiten <x-icon name="close"/></button>
            </div>
            @if ($showreel->embed)
                <div data-showreel-embed="{{ $showreel->embed }}"></div>
            @else
                <video aria-label="Showreel" src="{{ $showreel->url }}" controls playsinline preload="none"></video>
            @endif
            <a class="text-link" href="{{ $showreel->url }}" rel="noreferrer">Video rechtstreeks openen <x-icon name="external"/></a>
        </div>
    </dialog>
@endif
