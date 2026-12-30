<!doctype html>
<html lang="nl-BE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $preview }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="author" content="Nils Truyts">
    <meta name="robots" content="{{ isset($category) ? 'noindex,follow' : 'index,follow,max-image-preview:large' }}">
    <meta name="theme-color" content="#111214">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $settings->brand }}">
    <meta property="og:locale" content="nl_BE">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $preview }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:image:alt" content="{{ $shareAlt }}">
    @if (! isset($project) || ! $project->coverImage())
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $preview }}">
    <meta name="twitter:image" content="{{ $shareImage }}">
    <meta name="twitter:image:alt" content="{{ $shareAlt }}">
    @isset($schema)
        <script type="application/ld+json">{!! Illuminate\Support\Js::encode($schema) !!}</script>
    @endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top" @class(['front' => request()->routeIs('home')])>
<a class="skip" href="#inhoud">Naar de inhoud</a>
<div class="page-meter" aria-hidden="true"></div>
<header class="site-header">
    <div class="shell masthead">
        <a href="{{ route('home') }}" class="logo" aria-label="{{ $settings->brand }} – Startpagina">
            <img src="{{ $settings->logo ?: '/logo.webp' }}" width="168" height="51" alt="{{ $settings->brand }}">
        </a>
        <button class="menu-button" aria-expanded="false" aria-controls="navigation" type="button" hidden>
            <span class="sr-only">Menu</span><span></span><span></span>
        </button>
        <nav id="navigation" aria-label="Hoofdnavigatie">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('home') }}#portfolio" @if(request()->routeIs('projects.show')) aria-current="location" @endif>Portfolio</a>
            <a href="{{ route('home') }}#diensten">Diensten</a>
            <a href="{{ route('home') }}#over">Over mij</a>
        </nav>
        <a href="{{ route('home') }}#contact" class="contact-link">Contact</a>
    </div>
</header>
<main id="inhoud" tabindex="-1">
    @yield('content')
</main>
<footer class="shell flex flex-wrap items-center justify-between gap-5">
    <span>© {{ now()->year }} {{ $settings->brand }}</span>
    <div class="flex flex-wrap items-center gap-3 sm:gap-6">
        <x-social-links :profiles="$profiles"/>
        <a href="{{ route('privacy') }}">Privacy</a>
        <button type="button" aria-controls="cookie-choice" hidden>Cookievoorkeuren</button>
        <a href="{{ route('admin.index') }}">Beheer</a>
        <a class="circle go-top" href="#top" aria-label="Naar boven"><x-icon name="arrow" class="-rotate-90"/></a>
    </div>
</footer>
<aside id="cookie-choice" aria-label="Cookievoorkeuren" data-container="GTM-MNQJRGNT" data-measurement="G-5N7Z5SYHG4" hidden>
    <div class="shell flex flex-wrap items-center justify-between gap-3">
        <p>Mag ik met cookies van Google Analytics meten welke pagina’s je bezoekt?
            <a href="{{ route('privacy') }}#statistieken" class="whitespace-nowrap text-accent underline underline-offset-4">Meer info</a>
            <strong></strong>
        </p>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="pill" value="denied">Weigeren</button>
            <button type="button" class="pill" value="granted">Toestaan</button>
        </div>
    </div>
</aside>
</body>
</html>
