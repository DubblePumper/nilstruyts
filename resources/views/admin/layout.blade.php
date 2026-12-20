<!doctype html>
<html lang="nl-BE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#111214">
    <link rel="icon" href="/favicon.png">
    <title>{{ $title }} · Portfoliobeheer</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body @class(['sign-in' => request()->routeIs('login')])>
<a href="#inhoud" class="skip">Naar de inhoud</a>
<header class="masthead">
    <a href="{{ route('home') }}" class="logo"><img src="/logo.webp" width="210" height="64" alt="Nils Truyts · Startpagina"></a>
    @can('manage-portfolio')
        <nav class="tabs" aria-label="Beheer">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index', 'admin.projects.*')) aria-current="page" @endif>Projecten</a>
            <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif>Categorieën</a>
            <a href="{{ route('admin.services.index') }}" @if(request()->routeIs('admin.services.*')) aria-current="page" @endif>Diensten</a>
            <a href="{{ route('admin.settings.edit') }}" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>Website</a>
            <a href="{{ route('admin.messages.index') }}" @if(request()->routeIs('admin.messages.*')) aria-current="page" @endif>Berichten</a>
        </nav>
    @endcan
    <div class="tools">
        <a class="link" href="{{ route('home') }}">Bekijk website <x-icon name="external"/></a>
        @auth
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="button secondary">Uitloggen</button>
            </form>
        @endauth
    </div>
</header>
<main id="inhoud" class="wrap" tabindex="-1">
    <div class="heading">
        <h1>{{ $heading ?? $title }}</h1>
        @yield('action')
    </div>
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
    @yield('content')
</main>
</body>
</html>
