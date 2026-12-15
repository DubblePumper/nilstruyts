@props(['src', 'sizes' => '100vw', 'priority' => false, 'alt' => ''])
<img {{ $attributes }} src="{{ $src ?: '/logo.webp' }}"
     @if (in_array($src, ['/images/sport.webp', '/images/docu.webp', '/images/film.webp'], true))
         srcset="{{ str_replace('.webp', '-800.webp', $src) }} 800w, {{ $src }} 1672w"
         sizes="{{ $sizes }}"
     @endif
     @if ($priority) fetchpriority="high" @else loading="lazy" @endif
     width="1600" height="900" alt="{{ $alt }}">
