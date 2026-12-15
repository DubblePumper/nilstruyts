<!doctype html>
<html lang="nl-BE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#0b0d11">
    <link rel="icon" href="/favicon.png">
    <link rel="stylesheet" href="/fonts/manrope.css">
    <title>{{ $title }} · Portfoliobeheer</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
<a href="#inhoud" class="skip">Naar inhoud</a>
<header class="wrap">
    <div class="flex flex-wrap items-center justify-between gap-5 py-5">
        <a href="{{ route('home') }}"><img src="/logo.webp" width="168" height="51" alt="Nils Truyts · Startpagina"></a>
        <div class="flex flex-wrap items-center gap-5">
            <a class="link" href="{{ route('home') }}">Bekijk website <span aria-hidden="true">↗</span></a>
            @auth
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="button secondary">Uitloggen</button>
                </form>
            @endauth
        </div>
    </div>
    @auth
        <nav class="tabs" aria-label="Beheer">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index', 'admin.projects.*')) aria-current="page" @endif>Projecten</a>
            <a href="{{ route('admin.services.index') }}" @if(request()->routeIs('admin.services.*')) aria-current="page" @endif>Diensten</a>
            <a href="{{ route('admin.settings.edit') }}" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>Website</a>
            <a href="{{ route('admin.messages.index') }}" @if(request()->routeIs('admin.messages.*')) aria-current="page" @endif>Berichten</a>
        </nav>
    @endauth
</header>
<main id="inhoud" class="wrap">
    @if(session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <div role="alert" class="notice invalid">
            <strong>Controleer je invoer.</strong>
            <ul>
                @foreach($errors->keys() as $key)
                    <li><a href="#{{ $key }}">{{ $errors->first($key) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="flex flex-wrap justify-between items-end gap-6 mb-8">
        <div>
            <p class="marker">Portfoliobeheer</p>
            <h1>{{ $title }}</h1>
        </div>
        @yield('action')
    </div>
    @yield('content')
</main>
</body>
</html>
