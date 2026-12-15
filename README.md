# Nils Truyts Foto/Videografie

Nederlandstalig filmportfolio met Laravel 13, Blade, SQLite, Tailwind CSS 4 en Vite. De publieke pagina’s werken ook zonder JavaScript. Met JavaScript kun je door de filmstrook vegen, de pijltjestoetsen gebruiken en projecten filteren zonder de pagina opnieuw te laden.

## Lokaal starten

Gebruik PHP 8.5 met de Laravel-extensies, GD met WebP, PDO SQLite en Phar. Een nieuwe installatie gebruikt Composer 2 en Node.js met npm voor de build. De build is getest met Node 22.23.5. De PHP-server heeft tijdens het draaien geen Node.js nodig.

**Windows** — Dubbelklik op `START-WINDOWS.bat`. De eerste keer kies je in de terminal een e-mailadres en een beheerderswachtzin. Het venster is ook de lokale server. Laat het open en stop met Ctrl+C.

De gebruiksklare zip bevat de productieversie van `vendor` en `public/build`. Pak de zip helemaal uit. Voor deze versie volstaat een geschikte PHP-installatie. Gebruik voor ontwikkeling en tests ook `composer install` en `npm ci`.

**Terminal** — Voer in de projectmap het volgende uit bij een nieuwe installatie.

```sh
composer run setup
php artisan portfolio:admin
php artisan serve --host=127.0.0.1 --port=8080
```

Open [de site](http://127.0.0.1:8080) of [het beheer](http://127.0.0.1:8080/beheer). Er is geen registratiepagina of standaardaccount. Gebruik `php artisan portfolio:admin --reset` om de wachtzin van een bestaande beheerder te wijzigen. Het e-mailadres voor de login staat los van het publieke contactadres.

De opdracht `portfolio:setup` is beperkt tot de lokale omgeving. Ze maakt alleen bij een lege sleutel een nieuwe applicatiesleutel, voert migraties uit, vult de lege portfolio en koppelt de afbeeldingenmap. De seeder herstelt geen projecten die je later verwijdert. De oude Node-versie wordt niet meer gebruikt. Een eventuele oude `data.json` wordt niet automatisch ingelezen.

## Inhoud en media

- In **Projecten** kies je per project de categorie, rol, status, het jaartal, de beschrijving, het beeld en de video. Een concept verschijnt niet op de publieke pagina’s of in de sitemap. Geüploade media hebben zelf een openbare URL. De eerste drie gepubliceerde projecten met beeld verschijnen in de filmstrook.
- Onder **Website** beheer je logo, portret, teksten, telefoon, e-mail en showreel. Het domeinveld is administratief. De echte hostnaam komt uit `APP_URL` en de DNS-instellingen van de host.
- Gebruik voor video een openbare HTTPS-link naar YouTube, Vimeo of een MP4-bestand. Een MP4-showreel kan gedempt op de achtergrond afspelen. De bezoeker kan hem pauzeren. Bij verminderde beweging of databesparing start hij handmatig. YouTube en Vimeo laden na een klik. Voorzie bij eigen video's ondertitels en waar nodig een transcript of audiobeschrijving.
- Kies voor logo, projectbeeld of portret een HTTPS-link of upload JPG, PNG of WebP. Ondersteunde browsers verkleinen bestanden tot 20 MB lokaal. De server accepteert maximaal 2 MB en 4096 × 4096 pixels per bestand en slaat uploads opnieuw op in WebP. Houd rekening met de hostlimieten voor POST en uploads.
- **Diensten** beheert de lijst op de startpagina. **Berichten** bevat de contactaanvragen. Er wordt geen e-mail verstuurd. Naam, e-mail en bericht worden versleuteld opgeslagen.
- De startinhoud komt uit `initial.json`. Het oorspronkelijke logo en icoon zijn behouden. De sfeerbeelden in `public/images` zijn AI-illustraties. Controleer de bewerkte teksten en projectstatussen voor publicatie en vervang de beelden door eigen materiaal. Het lokale lettertype Manrope valt onder de [SIL Open Font License](public/fonts/OFL.txt).

## Ontwikkeling en controle

Gebruik `composer run dev` voor de lokale ontwikkelserver en Vite. Sluit een eerdere server op poort 8080 af. Gebruik `npm run build` om de bestanden in `public/build` te vernieuwen.

```sh
composer validate --strict
composer audit
npm audit
npm run build
composer test
```

PHPUnit gebruikt een afzonderlijke SQLite-database in geheugen. Gebruik Laravel Pint voor PHP. De optionele browsertest `python tests/Browser/portfolio.py` vereist Playwright voor Python met Chromium, een lokale server op poort 8080 en de originele startinhoud. De test verstuurt geen formulier.

## Productie en Railway

Serveer uitsluitend `public/` via HTTPS. Zet `APP_ENV=production`, `APP_DEBUG=false`, `APP_LOCALE=nl`, `APP_URL` op de volledige HTTPS-URL, `SESSION_SECURE_COOKIE=true` en `SESSION_ENCRYPT=true`. Bewaar een vaste, afzonderlijke `APP_KEY` in het geheimenbeheer. Configureer `TRUSTED_PROXIES` voor de echte reverse proxy met vertrouwde IP-adressen of CIDR-reeksen, gescheiden door komma’s. Controleer de afhandeling van HTTPS, het client-IP en de canonieke URL na publicatie.

Voor een eigen server gebruik je `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan migrate --force --seed`, `php artisan storage:link` en `php artisan optimize`. Zorg vooraf voor een lege SQLite-database bij de eerste installatie of een consistente back-up bij een update. Houd database en `storage/app` op permanente opslag. De PHP-gebruiker moet kunnen schrijven naar de databasemap, `storage` en `bootstrap/cache`. Maak de beheerder eenmalig aan via de terminal.

De meegeleverde [Railway-configuratie](railway.json) gebruikt [Railpack voor PHP](https://railpack.com/languages/php/) met één replica en één [volume](https://docs.railway.com/volumes/reference) op `/app/storage/app`. Stel bovenvermelde omgevingsvariabelen in de service in, gebruik `DB_CONNECTION=sqlite` en `DB_DATABASE=/app/storage/app/private/database.sqlite`, en laat `DB_URL` leeg. [Het startscript](railway-start.sh) draait de migraties na het aankoppelen, controleert de build en start de webserver en één scheduler. De gezondheidscontrole gebruikt `/up`. Gebruik geen extra scheduler op dezelfde installatie. Een domeinnaam en DNS moeten apart worden geregeld.

Controleer de contactgegevens, hostingprovider, bewaartermijn en privacytekst vóór publieke ingebruikname. Controleer na plaatsing `/up`, `/robots.txt`, `/sitemap.xml`, aanmelding, HTTPS, mediabestanden en de werking van de scheduler. Er draait geen achtergrondwachtrij voor deze site.

## Back-up en herstel

Start buiten Railway de Laravel-scheduler één keer via `php artisan schedule:work` of roep `php artisan schedule:run` elke minuut aan. De lokale Windows-starter start alleen de webserver. De scheduler ruimt dagelijks om 02.00 UTC berichten ouder dan twaalf maanden op. Om 02.15 UTC volgt een SQLite-snapshot met openbare uploads. Na een geslaagde back-up worden eigen archieven ouder dan zeven dagen opgeruimd.

Maak handmatig een back-up met `php artisan portfolio:backup`. De zipbestanden staan in `storage/app/private/backups`. Bewaar een beveiligde kopie buiten de server. Bewaar ook de oorspronkelijke `APP_KEY` afzonderlijk. Zonder die sleutel kun je de berichten niet ontsleutelen.

1. Zet de installatie tijdens herstel in onderhoud en pauzeer de scheduler. Bewaar eerst de bestaande database en uploads.
2. Pak het gekozen archief uit in een aparte, afgeschermde map. Controleer de database met SQLite `PRAGMA integrity_check` en controleer de bestanden.
3. Herstel `database/database.sqlite` op het ingestelde databasepad, samen met de bijbehorende map `storage/app/public` en de oorspronkelijke sleutel. Gebruik de bijpassende codeversie. Meng geen oude SQLite WAL-bestanden met de herstelde database.
4. Controleer rechten, opslagkoppeling, migratiestatus, toegang tot berichten en afbeeldingen. Bouw de caches opnieuw op, activeer de scheduler en beëindig de onderhoudsmodus.
