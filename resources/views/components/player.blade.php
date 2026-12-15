@props(['video', 'title', 'poster'])
@if ($video->embed)
    <div class="player external-player">
        <x-picture :src="$poster" :priority="true"/>
        <div>
            <a href="{{ $video->url }}" class="pill" data-embed="{{ $video->embed }}" data-title="{{ $title }}">
                <x-icon name="play"/> Afspelen via {{ $video->provider }}
            </a>
            <p>Bij het afspelen ontvangt {{ $video->provider }} je IP-adres en browsergegevens. <a href="{{ route('privacy') }}">Meer uitleg</a></p>
        </div>
    </div>
@else
    <video class="player" aria-label="{{ $title }}" poster="{{ $poster ?: '/images/hero.webp' }}" src="{{ $video->url }}" controls playsinline preload="none"></video>
@endif
<a href="{{ $video->url }}" class="text-link mt-4" rel="noreferrer">Video rechtstreeks openen <x-icon name="external"/></a>
