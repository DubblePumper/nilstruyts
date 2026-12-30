@extends('portfolio.layout')

@section('content')
<article class="shell detail prose">
    <a href="{{ route('home') }}" class="back"><x-icon name="arrow" class="rotate-180"/> Terug naar de startpagina</a>
    <h1>Privacy<span class="period">.</span></h1>
    <h2>Als je contact opneemt</h2>
    <p>Ik ben Nils Truyts en beheer deze website. Als je het formulier gebruikt, ontvang ik je naam, e-mailadres en bericht in mijn afgeschermde inbox. Als je een dienst of voorkeursdatum kiest, staat die ook in je bericht. Ik gebruik je gegevens om je vraag te beantwoorden of een samenwerking voor te bereiden. Deel hier geen gevoelige informatie.</p>
    <p>Ik ontvang via de maildienst van Rasendo (Google Workspace) een kopie van je aanvraag op mijn Gmail-adres. Je e-mailadres staat in de antwoordregel zodat ik je rechtstreeks kan antwoorden. De bewaartermijn van de site geldt niet automatisch voor deze mailboxen.</p>
    <p>De site bewaart je aanvraag versleuteld. De dagelijkse opruimtaak verwijdert berichten die ouder zijn dan twaalf maanden. De lokale back-ups worden na zeven dagen vervangen. De hostingprovider verwerkt de gegevens voor de werking van de site.</p>
    <h2>Cookies en externe media</h2>
    <p>De site gebruikt functionele cookies om formulieren en de toegang tot het beheer te beveiligen. De sessie verloopt na {{ config('session.lifetime') }} minuten inactiviteit. Om misbruik tegen te gaan beperkt de site tijdelijk het aantal aanvragen per netwerkadres.</p>
    <p id="statistieken">Alleen met je toestemming laad ik Google Analytics via Google Tag Manager. Zo zie ik welke pagina’s en projecten bezoekers bekijken. Google ontvangt onder meer de bezochte pagina, informatie over je browser en apparaat en bij de verbinding je IP-adres. Google kan gegevens buiten de Europese Economische Ruimte verwerken.</p>
    <p>De functionele cookie <code>nt_analytics</code> onthoudt je keuze 180 dagen. Bij toestemming gebruikt Google de cookies <code>_ga</code> en <code>_ga_*</code> om bezoekers en sessies te onderscheiden. Ook die cookies blijven maximaal 180 dagen bewaard. Via ‘Cookievoorkeuren’ onderaan elke pagina kun je je keuze wijzigen. Bij intrekking stopt de meting en verwijdert de site deze analysecookies. Ook zonder toestemming kun je de hele site gebruiken.</p>
    <p>Wanneer je een video van YouTube of Vimeo start, maakt je browser verbinding met die dienst. De aanbieder kan gegevens buiten de Europese Economische Ruimte verwerken en cookies plaatsen. Lees meer bij <a href="https://policies.google.com/privacy?hl=nl" rel="noreferrer">Google</a> of <a href="https://vimeo.com/privacy" rel="noreferrer">Vimeo</a>. Extern gehoste afbeeldingen en rechtstreekse videobestanden kunnen bij het openen van de pagina al je IP-adres en browsergegevens aan hun host doorgeven.</p>
    <h2>Je gegevens inkijken of verwijderen</h2>
    <p>Mail naar <a href="mailto:{{ $settings->email }}">{{ $settings->email }}</a> voor inzage, verbetering, verwijdering, beperking, bezwaar of overdracht van je gegevens. Meer informatie over je rechten en hoe je een klacht kunt indienen vind je bij de <a href="https://www.gegevensbeschermingsautoriteit.be/burger/privacy/wat-zijn-mijn-rechten" rel="noreferrer">Belgische Gegevensbeschermingsautoriteit</a>.</p>
</article>
@endsection
