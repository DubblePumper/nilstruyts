<!doctype html>
<html lang="nl-BE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $exception->getStatusCode() }} – Nils Truyts</title>
    <link rel="icon" href="/favicon.png">
    <link rel="stylesheet" href="/fonts/manrope.css">
    @vite('resources/css/app.css')
</head>
<body>
<main class="shell detail prose">
    <p class="kicker">Nils Truyts / {{ $exception->getStatusCode() }}</p>
    <h1>{{ match ($exception->getStatusCode()) {
        403 => 'Geen toegang.',
        413 => 'Bestand te groot.',
        419 => 'Je sessie is verlopen.',
        429 => 'Probeer het over enkele minuten opnieuw.',
        default => 'Pagina niet gevonden.',
    } }}</h1>
    <a class="pill" href="/">Naar de startpagina</a>
</main>
</body>
</html>
