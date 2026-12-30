# Nils Truyts Foto/Videografie

Nederlandstalig portfolio voor foto, video, montage en liveproductie met Laravel 13, Blade, SQLite, Tailwind CSS 4 en Vite. De publieke pagina’s en het contactformulier werken ook zonder JavaScript. Met JavaScript kun je wisselen tussen raster en lijst en projectbeelden vergroten.

## Lokaal starten

Gebruik PHP 8.5 met de Laravel-extensies, GD met WebP, PDO SQLite en Phar. Een nieuwe installatie gebruikt Composer 2 en Node.js met npm voor de build. De build is getest met Node 22.23.5. De PHP-server heeft tijdens het draaien geen Node.js nodig.

**Windows** — Dubbelklik op `START-WINDOWS.bat`. De eerste keer kies je in de terminal een e-mailadres en een unieke beheerderswachtzin van minstens 16 tekens. Tijdens het typen blijft de wachtzin verborgen. Laat het venster open zolang je de lokale site gebruikt. Stop de server met Ctrl+C.

De gebruiksklare zip bevat de productieversie van `vendor` en `public/build`. Pak de zip helemaal uit. Voor deze versie volstaat een geschikte PHP-installatie. Gebruik voor ontwikkeling en tests ook `composer install` en `npm ci`.

**Terminal** — Voer in de projectmap het volgende uit bij een nieuwe installatie.

```sh
composer run setup
php artisan portfolio:admin
php artisan serve --host=127.0.0.1 --port=8080
```

Open [de site](http://127.0.0.1:8080) of [het beheer](http://127.0.0.1:8080/beheer). Er is geen registratiepagina of standaardaccount. Gebruik `php artisan portfolio:admin --reset` om de wachtzin van een bestaande beheerder te wijzigen. Het e-mailadres voor de login staat los van het publieke contactadres.

De opdracht `portfolio:setup` is beperkt tot de lokale omgeving. Ze maakt alleen bij een lege sleutel een nieuwe applicatiesleutel, voert migraties uit, vult de lege portfolio en koppelt de afbeeldingenmap. De seeder herstelt geen projecten die je later verwijdert. Bewaar lokaal `.env`, `database/database.sqlite` en `storage/app` op een veilige plek buiten de publieke webmap.

## Wegwijs in het project

| Onderdeel | Locatie |
|---|---|
| Publieke pagina’s, contactformulier en sitemap | `resources/views/portfolio` |
| Beheer | `resources/views/admin` met `projects`, `services` en gedeelde `partials` |
| Herbruikbare beeld-, video- en icooncomponenten | `resources/views/components` |
| Startinhoud van een lege installatie | `database/seeders/portfolio.json` |
| Publieke routes, beheer en geplande taken | `routes/web.php`, `routes/admin.php` en `routes/console.php` |

## Inhoud en media

- In **Projecten** kies je per project de categorie, rol, status, het jaartal, de beschrijving, het beeld en de video. Een concept verschijnt niet op de publieke pagina’s of in de sitemap. Geüploade media hebben zelf een openbare URL.
- Sleep in **Projecten** de greep links naar de gewenste plaats. De pijlen verplaatsen een project één plaats of direct naar boven, ook vanaf een volgende pagina. De volgorde wordt meteen opgeslagen en geldt voor het portfolio, de filters en **Volgend project**. Nieuwe projecten komen onderaan.
- In **Categorieën** kun je namen toevoegen of wijzigen. Een naamswijziging geldt ook voor alle gekoppelde projecten en concepten. Verwijderen kan zodra er geen projecten meer gekoppeld zijn. Je kunt ook een nieuwe naam typen bij een project. De vier oorspronkelijke filters zijn standaard zichtbaar. Een nieuwe of hernoemde categorie verschijnt zodra er een gepubliceerd project in staat.
- Onder **Projecten → Fotogalerij** voeg je maximaal 10 foto’s per keer toe, tot 40 per project. Beschrijf elke foto kort. Zonder apart projectbeeld dient de eerste foto als omslag en als deelafbeelding. Bij een video of apart projectbeeld staat de reeks eronder. De bezoeker kan vegen of de pijlen gebruiken.
- Onder **Website** beheer je logo, portret, teksten, telefoon, e-mail en showreel. Het domeinveld is administratief. De echte hostnaam komt uit `APP_URL` en de DNS-instellingen van de host.
- Zonder showreel kan de bezoeker bij het portfolio een fotomontage afspelen van de eerste drie gepubliceerde projecten met eigen beeld. De meegeleverde illustraties tellen niet mee. De optionele muziek staat standaard uit. De site respecteert de systeemvoorkeur voor minder beweging.
- Gebruik voor video een openbare HTTPS-link naar YouTube, Vimeo of een MP4-bestand. Een YouTube-kanaallink bij een project toont een knop naar het kanaal. YouTube- en Vimeo-spelers laden na een klik. Voorzie bij eigen video's ondertitels en waar nodig een transcript of audiobeschrijving.
- Onder **Website → Showreel** kun je ook een MP4-bestand tot 80 MB uploaden, bij voorkeur H.264. De banner herhaalt de eerste 20 seconden gedempt. Een kortere video wordt in zijn geheel herhaald. Je kunt de preview pauzeren of de volledige video op het hele scherm afspelen. Bij verminderde beweging of databesparing start de preview alleen op verzoek. Zonder JavaScript opent de link rechtstreeks. Laat de velden leeg om de huidige showreel te behouden.
- Kies voor logo, projectbeeld of portret een HTTPS-link of upload JPG, PNG of WebP. Ondersteunde browsers verkleinen bestanden tot 20 MB lokaal. De server accepteert maximaal 2 MB en 4096 × 4096 pixels per bestand en slaat uploads opnieuw op in WebP. Houd rekening met de hostlimieten voor POST en uploads.
- **Diensten** beheert de lijst op de startpagina en de keuzes in het contactformulier. **Berichten** bevat de contactaanvragen en de verzendstatus. Naam, e-mail en bericht worden versleuteld opgeslagen. Een gekozen dienst en voorkeursdatum staan bovenaan het bericht. De kalender gebruikt de Belgische datum. Een aanvraag reserveert geen tijdslot.
- De huisstijl gebruikt het V4-logo, het oorspronkelijke icoon, blauw en het systeemlettertype. De drie sfeerbeelden in `public/images` zijn AI-illustraties. Vervang ze in **Projecten** door eigen materiaal.
- Alleen na toestemming laden de publieke pagina’s Google Analytics via Tag Manager. De keuze blijft 180 dagen bewaard. Via **Cookievoorkeuren** in de voettekst kun je de meting stoppen en de analysecookies verwijderen. Houd `data-container` en `data-measurement` in `resources/views/portfolio/layout.blade.php` gelijk aan de gepubliceerde GTM-container en de bijbehorende GA4-meet-ID.

## Ontwikkeling en controle

Gebruik `composer run dev` voor de lokale ontwikkelserver en Vite. Sluit een eerdere server op poort 8080 af. Gebruik `npm run build` om de bestanden in `public/build` te vernieuwen.

```sh
composer validate --strict
composer audit
npm audit
npm run build
composer test
```

PHPUnit gebruikt een afzonderlijke SQLite-database in geheugen. Gebruik Laravel Pint voor PHP. De optionele browsertests vereisen Playwright voor Python met Chromium.

- `python tests/Browser/portfolio.py` gebruikt een lokale server op poort 8080 met de originele startinhoud. De test verstuurt geen formulier.
- `python tests/Browser/showreel.py` gebruikt dezelfde lokale server met een geüploade MP4 van minstens twee seconden. Kies een video langer dan 20 seconden om ook het afkappen van de preview te testen.
- `python tests/Browser/project_order.py` start zelf een lokale server met een tijdelijke SQLite-database. Stop eerst de Vite-ontwikkelserver en voer `npm run build` uit.

## Productie op de VPS

Serveer uitsluitend `public/` via HTTPS. Zet `APP_ENV=production`, `APP_DEBUG=false`, `APP_LOCALE=nl`, `APP_URL` op de volledige HTTPS-URL, `SESSION_SECURE_COOKIE=true` en `SESSION_ENCRYPT=true`. Bewaar een vaste, afzonderlijke `APP_KEY` in het geheimenbeheer. Configureer `TRUSTED_PROXIES` voor de echte reverse proxy met vertrouwde IP-adressen of CIDR-reeksen, gescheiden door komma’s. Controleer de afhandeling van HTTPS, het client-IP en de canonieke URL na publicatie.

Voor een eigen server gebruik je `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan migrate --force --seed`, `php artisan storage:link` en `php artisan optimize`. Zorg vooraf voor een lege SQLite-database bij de eerste installatie of een consistente back-up bij een update. Houd database en `storage/app` op permanente opslag. De PHP-gebruiker moet kunnen schrijven naar de databasemap, `storage` en `bootstrap/cache`. Maak de beheerder eenmalig aan via de terminal.

De VPS gebruikt Docker Compose in `/opt/nilstruyts`. De webserver, PHP en de scheduler draaien in afzonderlijke containers. `current` verwijst naar de actieve versie in `releases`. De database, uploads en configuratie blijven onder `shared` bewaard bij een update. Laat de bestaande scheduler als enige de geplande taken uitvoeren.

Voor uploads gebruikt PHP `upload_max_filesize=80M` en `post_max_size=88M`. Nginx laat maximaal 88 MB toe op `/beheer/website` en 24 MB op de schrijfroutes van `/beheer/projecten`. Reserveer voldoende tijdelijke ruimte in beide containers. Laat onder `/storage/` uitsluitend gegenereerde bestandsnamen met 40 letters of cijfers toe, als WebP in `portfolio/` en als MP4 in `showreels/`. Test na herconfiguratie ook de HTTP-rangeverzoeken voor video.

Voer op de VPS vanuit de projectmap de gewenste beheeropdracht uit.

```sh
docker compose ps
docker compose exec app php artisan portfolio:admin
docker compose exec app php artisan portfolio:backup
```

Controleer de contactgegevens, hostingprovider, bewaartermijn en privacytekst vóór publieke ingebruikname. Controleer na plaatsing `/up`, `/robots.txt`, `/sitemap.xml`, aanmelding, HTTPS, mediabestanden en de werking van de scheduler.

### Contactmail op de VPS

De lokale installatie bewaart berichten zonder e-mail te versturen. Met `RASENDO_MAIL_SOCKET=/run/nilstruyts-mail/contact.sock` markeert Laravel nieuwe berichten voor verzending. De enige scheduler draait elke minuut `portfolio:deliver-mail` en verwerkt maximaal twee aanvragen. De ontvanger is vast ingesteld op `nils.truyts@gmail.com`. Het adres van de bezoeker staat in `Reply-To`. Oude aanvragen worden niet automatisch verstuurd.

De mail heeft een HTML-versie en een tekstversie. Elke aanvraag krijgt een korte referentie in het onderwerp. De antwoordknop opent een mail aan de bezoeker. De link naar **Berichten** vereist een beheerderslogin. De tests in `ContactMailTest` gebruiken Node om de opmaak lokaal te controleren zonder een mail te versturen.

De afgeschermde koppeling staat in `resources/relay`. Installeer op de VPS `rasendo.mjs` onder `/opt/nilstruyts/mail` en beide units onder `/etc/systemd/system`, uitsluitend schrijfbaar voor root. Maak de systeemgroep `nilstruyts-mail` en de map `/opt/nilstruyts/mail/run` aan. Herlaad systemd en activeer `nilstruyts-mail.socket`. Alleen de scheduler krijgt die map als alleen-lezen koppeling op `/run/nilstruyts-mail` en de numerieke groeps-ID als aanvullende groep. De service gebruikt de bestaande Google-koppeling binnen `rasendo-website-1` en vereist de Rasendo-module `server/google.js` en Node met SQLite en `import.meta.main` (getest op 22.23.4). Bij wijzigingen aan die container moet deze koppeling opnieuw worden gecontroleerd. De portfolio heeft geen Google-sleutels of Docker-toegang nodig.

De beheerpagina toont aanvaarding door Gmail, geen inboxbevestiging. Bij een verbindingsfout of een expliciet tijdelijke weigering volgen nieuwe pogingen na 1, 5, 15 en 60 minuten. Bij een onzekere uitkomst volgt geen automatische herhaling. Controleer dan eerst de mailbox. Bij herstel uit een oude back-up controleer je de nog openstaande statussen vóór het herstarten van de scheduler. Het opruimen van de lokale berichten verwijdert geen e-mailkopieën in de twee mailboxen.

## Back-up en herstel

De scheduler ruimt dagelijks om 02.00 UTC berichten ouder dan twaalf maanden op. Om 02.15 UTC volgt een SQLite-snapshot met openbare uploads. Na een geslaagde back-up worden eigen archieven ouder dan zeven dagen opgeruimd. De Windows-starter start alleen de webserver. Gebruik lokaal desgewenst `php artisan schedule:work` in een apart venster.

Maak handmatig een back-up met `php artisan portfolio:backup`. De zipbestanden staan in `storage/app/private/backups`. Bewaar een beveiligde kopie buiten de server. Bewaar ook de oorspronkelijke `APP_KEY` afzonderlijk. Zonder die sleutel kun je de berichten niet ontsleutelen.

1. Zet de installatie tijdens herstel in onderhoud en pauzeer de scheduler. Bewaar eerst de bestaande database en uploads.
2. Pak het gekozen archief uit in een aparte, afgeschermde map. Controleer de database met SQLite `PRAGMA integrity_check` en controleer de bestanden.
3. Herstel `database/database.sqlite` op het ingestelde databasepad, samen met de bijbehorende map `storage/app/public` en de oorspronkelijke sleutel. Gebruik de bijpassende codeversie. Meng geen oude SQLite WAL-bestanden met de herstelde database.
4. Controleer rechten, opslagkoppeling, migratiestatus, toegang tot berichten en afbeeldingen. Bouw de caches opnieuw op, activeer de scheduler en beëindig de onderhoudsmodus.
