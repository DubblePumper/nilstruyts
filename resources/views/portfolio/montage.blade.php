<dialog id="montage" class="montage" aria-labelledby="montage-title">
    <div class="montage-bar">
        <div>
            <p id="montage-title" class="montage-label">Fotomontage</p>
            <small data-montage-credit>AI-sfeerbeelden</small>
        </div>
        <button type="button" class="montage-close" data-montage-close>
            Sluiten <x-icon name="close"/>
        </button>
    </div>

    <div class="montage-stage" aria-live="polite" aria-atomic="true">
        @foreach ([null, ...$spotlights] as $entry)
            @php($frameImage = $entry?->image ?? '/images/golden-hour.webp')
            @php($frameTitle = $entry?->title ?? $settings->tagline)
            <figure class="montage-frame" aria-hidden="true" @if (Str::startsWith($frameImage, '/images/')) data-ai @endif>
                <x-picture :src="$frameImage" sizes="(orientation: portrait) 145vh, 100vw"/>
                <figcaption>
                    <p class="montage-label">
                        <span>0{{ $loop->iteration }}</span>
                        {{ $entry?->category ?? $settings->brand }}
                        @if ($entry?->year) · {{ $entry->year }} @endif
                    </p>
                    <p @class(['montage-title', 'montage-long' => Str::length($frameTitle) > 29])>
                        <span>{{ $frameTitle }}</span>
                    </p>
                </figcaption>
            </figure>
        @endforeach
    </div>

    <div class="montage-controls">
        <div class="flex items-center">
            <button type="button" data-montage-prev aria-label="Vorig beeld" aria-keyshortcuts="ArrowLeft">
                <x-icon name="arrow" class="rotate-180"/>
            </button>
            <button type="button" data-montage-play aria-label="Afspelen" autofocus>
                <x-icon name="play"/><x-icon name="pause"/>
            </button>
            <button type="button" data-montage-next aria-label="Volgend beeld" aria-keyshortcuts="ArrowRight">
                <x-icon name="arrow"/>
            </button>
        </div>
        <div class="montage-timeline">
            <div class="montage-track" aria-hidden="true">
                @foreach ($spotlights as $entry)<span></span>@endforeach
                <span></span>
            </div>
            <input type="range" min="0" step="0.1" value="0" aria-label="Positie in de fotomontage">
        </div>
        <p class="montage-time" aria-hidden="true">
            <span data-montage-time></span> / <span data-montage-duration></span>
        </p>
        <button type="button" data-montage-sound aria-label="Sfeermuziek" aria-pressed="false" hidden>
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 9h4l5-4v14l-5-4H3z"/>
                <path d="m16 10 5 5m0-5-5 5"/>
                <path d="M16 9q3 3 0 6m3-9q6 6 0 12"/>
            </svg>
        </button>
    </div>
</dialog>
