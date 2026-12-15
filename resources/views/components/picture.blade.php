@props(['src', 'sizes' => '100vw', 'priority' => false])
<img {{ $attributes }} src="{{ $src ?: '/images/hero.webp' }}"
     @if ($src === '/images/golden-hour.webp')
         srcset="/images/golden-hour-360.webp 360w, /images/golden-hour-960.webp 960w, /images/golden-hour.webp 1923w"
         sizes="{{ $sizes }}"
     @elseif (in_array($src, ['/images/hero.webp', '/images/sport.webp', '/images/docu.webp', '/images/film.webp'], true))
         srcset="{{ str_replace('.webp', '-800.webp', $src) }} 800w, {{ $src }} {{ $src === '/images/hero.webp' ? 1939 : 1672 }}w"
         sizes="{{ $sizes }}"
     @endif
     @if ($priority) fetchpriority="high" @else loading="lazy" @endif
     width="1600" height="900" alt="">
