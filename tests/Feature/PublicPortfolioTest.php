<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PublicPortfolioTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_production_health_check_only_accepts_the_configured_host(): void
    {
        $this->beforeApplicationDestroyed(static fn () => Request::setTrustedHosts([]));
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.url' => 'https://portfolio.example']);

        $this->get('https://portfolio.example/up')->assertOk();
        $this->get('https://healthcheck.railway.app/up')->assertBadRequest();
    }

    public function test_server_rendered_home_identity_navigation_and_headers(): void
    {
        $this->seed();
        $response = $this->get('/')->assertOk()->assertSee('Verhalen')->assertSee('in beweging')
            ->assertSee('Eendracht Aalst')->assertSee('Camerawerk')->assertSee('RITCS')
            ->assertSee('tel:0470430670')->assertSee('mailto:nils.truyts@gmail.com')
            ->assertSee('application/ld+json')->assertSee('rel="canonical"', false)
            ->assertSee('href="/favicon.png"', false)->assertSee('name="_token"', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->get('/privacy')->assertOk()->assertSee('Cookies')
            ->assertDontSeeText(['Fotostudio', 'fotostudio', 'werkbeeld', 'Diafragma', 'kleurcorrectie']);
        $this->get('/beheer/inloggen')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_v4_header_lists_the_disciplines_and_reserves_the_montage_for_published_work(): void
    {
        $this->seed();
        $this->get('/')->assertOk()
            ->assertSeeText('Foto • Video • Montage • Liveproductie')
            ->assertSeeText('Videograaf, cameramaker en editor. Van live sport tot documentaire en creatieve filmprojecten.')
            ->assertDontSeeText(['Film · Video · Liveproductie', 'Fotostudio', 'fotostudio', 'Diafragma', 'kleurcorrectie'])
            ->assertDontSee(['id="studio"', 'data-studio', 'class="lens"', 'id="aperture"', 'data-aperture', 'data-grade'], false)
            ->assertDontSee('golden-hour')->assertDontSee('data-open-montage');

        Project::factory()->draft()->create(['image' => '/storage/concept.webp']);
        Project::factory()->create(['image' => '/storage/mijn-film.webp']);
        $this->get('/')->assertOk()->assertSee('data-open-montage')
            ->assertSeeInOrder(['id="montage"', '/storage/mijn-film.webp', '</dialog>'], false)
            ->assertDontSee('/storage/concept.webp');

        Setting::current()->update(['tagline' => 'Mijn eigen kop', 'showreel' => 'https://vimeo.com/1234']);
        $this->get('/')->assertOk()->assertSeeText('Mijn eigen kop')
            ->assertSee('<dialog id="showreel"', false)->assertDontSee('data-open-montage');
    }

    public function test_only_trailing_periods_in_visible_titles_are_accented(): void
    {
        $settings = Setting::factory()->create(['tagline' => 'Beleving. In <beeld>.']);
        $project = Project::factory()->create(['title' => 'Film nr. 1.']);
        $home = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $this->assertSame('Beleving. In <beeld>.', trim($home->querySelector('h1')->textContent));
        $this->assertSame('Film nr. 1.', trim($home->querySelector('.work h3')->textContent));
        $this->assertCount(6, $home->querySelectorAll('h1, h2, .work h3'));
        foreach ($home->querySelectorAll('h1, h2, .work h3') as $heading) {
            $this->assertSame('.', $heading->querySelector('.period:last-child')?->textContent);
            $this->assertCount(1, $heading->querySelectorAll('.period'));
        }

        $detail = HTMLDocument::createFromString($this->get(route('projects.show', $project->slug))->assertOk()->getContent(), LIBXML_NOERROR);
        $this->assertSame('Film nr. 1.', trim($detail->querySelector('h1')->textContent));
        $this->assertSame('.', $detail->querySelector('h1 .period')?->textContent);
        $settings->update(['tagline' => 'Zonder punt']);
        $plain = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $this->assertSame('Zonder punt', trim($plain->querySelector('h1')->textContent));
        $this->assertNull($plain->querySelector('h1 .period'));
    }

    public function test_only_public_pages_offer_optional_analytics_without_preloading_google(): void
    {
        $project = Project::factory()->create();
        foreach (['/', '/privacy', route('projects.show', $project->slug)] as $url) {
            $response = $this->get($url)->assertOk()->assertSeeText(['Weigeren', 'Toestaan', 'Cookievoorkeuren'])
                ->assertDontSee('https://www.googletagmanager.com', false);
            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self' https://www.googletagmanager.com", $policy);
            $this->assertStringContainsString('https://www.google-analytics.com', $policy);
            $this->assertStringNotContainsString("'unsafe-inline'", $policy);
            $this->assertStringNotContainsString("'unsafe-eval'", $policy);
        }
        $this->get('/privacy')->assertSeeText('Google Analytics')->assertDontSeeText('Er zijn geen advertentiepixels of analysecookies');
        $admin = $this->get('/beheer/inloggen')->assertOk()->assertDontSeeText('Cookievoorkeuren');
        $this->assertStringNotContainsString('google', $admin->headers->get('Content-Security-Policy'));
    }

    public function test_error_headings_have_a_coloured_period_without_loading_analytics(): void
    {
        $this->get('/onbekend')->assertNotFound()
            ->assertSee('Pagina niet gevonden<span class="period">.</span>', false)
            ->assertDontSee('GTM-MNQJRGNT');
        $this->view('errors.5xx')->assertSeeText('De website is tijdelijk niet beschikbaar.')
            ->assertSee('fill="#0072d4">.</text>', false)->assertDontSee('GTM-MNQJRGNT');
    }

    public function test_social_links_and_home_schema_identify_the_same_profiles(): void
    {
        $this->seed();
        $home = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $graph = $this->schemaGraph($home);
        $person = $graph->sole('@type', 'Person');
        $this->assertSame('Nils Truyts', $person['name']);
        $this->assertSame($person['@id'], $graph->sole('@type', 'ProfilePage')['mainEntity']['@id']);
        $this->assertSame($person['@id'], $graph->sole('@type', 'WebSite')['publisher']['@id']);
        $this->assertCount(4, $graph->where('@type', 'Service'));

        $profiles = [
            'instagram' => ['https://www.instagram.com/nils.truyts/', 'Instagram'],
            'facebook' => ['https://www.facebook.com/nils.tr', 'Facebook'],
            'linkedin' => ['https://www.linkedin.com/in/nils-truyts-8981b2252/', 'LinkedIn'],
        ];
        foreach ($profiles as $network => [$url, $label]) {
            $this->assertContains($url, $person['sameAs']);
            foreach (['#contact', 'footer'] as $location) {
                $link = $home->querySelector("$location .social-links:not([hidden]) a[data-profile='$network']:not([hidden])");
                $this->assertSame($url, $link?->getAttribute('href'));
                $this->assertSame('Nils Truyts op '.$label, $link->getAttribute('aria-label'));
                $this->assertNotNull($link->querySelector('svg:not([hidden]) > *'));
            }
        }
    }

    public function test_home_social_preview_describes_the_actual_png(): void
    {
        $home = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $meta = fn (string $property) => $home->querySelector('meta[property="og:image'.$property.'"]')?->getAttribute('content');
        $image = $meta('');
        $this->assertStringStartsWith(url('/').'/', $image);
        $this->assertSame('image/png', $meta(':type'));
        $this->assertSame('1200', $meta(':width'));
        $this->assertSame('630', $meta(':height'));
        $size = getimagesize(public_path(ltrim(parse_url($image, PHP_URL_PATH), '/')));
        $this->assertSame([1200, 630, IMAGETYPE_PNG], array_slice($size, 0, 3));
    }

    public function test_project_schema_identifies_the_contributor_and_breadcrumbs(): void
    {
        $project = Project::factory()->create();
        $url = route('projects.show', $project->slug);
        $page = HTMLDocument::createFromString($this->get($url)->assertOk()->getContent(), LIBXML_NOERROR);
        $this->assertSame($url, $page->querySelector('link[rel="canonical"]')?->getAttribute('href'));
        $graph = $this->schemaGraph($page);
        $person = $graph->sole('@type', 'Person');
        $work = $graph->sole('@type', 'CreativeWork');
        $this->assertNotEmpty($person['@id']);
        $this->assertSame($person['@id'], $work['contributor']['@id']);
        $this->assertNotEmpty($graph->sole('@type', 'BreadcrumbList')['itemListElement']);
    }

    public function test_only_existing_portfolio_pages_have_their_own_canonical_url(): void
    {
        Project::factory()->count(13)->create();
        foreach (['/' => route('home').'/', '/?page=2' => route('home', ['page' => 2])] as $path => $url) {
            $page = HTMLDocument::createFromString($this->get($path)->assertOk()->getContent(), LIBXML_NOERROR);
            $this->assertSame($url, $page->querySelector('link[rel="canonical"]')?->getAttribute('href'));
        }
        $this->get('/?page=3')->assertNotFound();
        $this->get('/?page[]=2')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('home', ['page' => 2]))
            ->assertDontSee('?page=3')->assertDontSee('categorie=')->assertSee('<lastmod>', false);
    }

    private function schemaGraph(HTMLDocument $document): Collection
    {
        $scripts = $document->querySelectorAll('script[type="application/ld+json"]');
        $this->assertCount(1, $scripts);
        $schema = json_decode($scripts->item(0)->textContent, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $schema['@context']);

        return collect($schema['@graph']);
    }

    public function test_project_previews_end_at_word_boundaries_without_shortening_the_page_text(): void
    {
        $prefix = str_repeat('film ', 30);
        $description = $prefix.'montagetechnieken en camerawerk';
        $project = Project::factory()->create(['description' => $description]);
        $preview = rtrim($prefix).'…';

        $this->get(route('projects.show', $project->slug))->assertOk()
            ->assertSee('name="description" content="'.$preview.'"', false)
            ->assertSee('property="og:description" content="'.$preview.'"', false)
            ->assertSee('name="twitter:description" content="'.$preview.'"', false)
            ->assertSee($description);
    }

    public function test_drafts_do_not_leak_in_html_categories_navigation_or_sitemap(): void
    {
        $draft = Project::factory()->draft()->create(['title' => 'Geheim project', 'category' => 'Verborgen']);
        $visible = Project::factory()->create(['title' => 'Mijn <film>']);
        foreach (['/', '/sitemap.xml', '/projecten/'.$visible->slug] as $path) {
            $this->get($path)->assertOk()->assertDontSee($draft->title)->assertDontSee($draft->slug)->assertDontSee('Verborgen');
        }
        $this->get('/projecten/'.$draft->slug)->assertNotFound()->assertSeeText('Pagina niet gevonden.');
        $this->get('/projecten/'.$visible->slug)->assertSee($visible->title)->assertDontSee('<film>', false);
        $this->get('/robots.txt')->assertSee(route('sitemap'))->assertSee('Disallow: /beheer');
        $xml = $this->get('/sitemap.xml')->assertSee(route('projects.show', $visible->slug))->getContent();
        $this->assertCount(3, simplexml_load_string($xml)->url);
    }

    public function test_filters_and_pagination_work_without_javascript(): void
    {
        $this->get('/')->assertOk()->assertSee('nog geen projecten')->assertDontSee('data-next');
        Project::factory()->count(13)->create(['category' => 'Live & sport']);
        $other = Project::factory()->create(['title' => 'Andere categorie', 'category' => 'Cultuur']);
        $this->get('/?categorie=Live%20%26%20sport')->assertOk()->assertSee('Volgende pagina')->assertDontSee($other->title)
            ->assertSee('noindex,follow');
        $this->get('/?categorie=Live%20%26%20sport&page=2')->assertOk()->assertSee('Vorige pagina')->assertDontSee($other->title);
        $this->get('/?categorie=onbekend')->assertNotFound();
        $this->get('/?categorie[]=array')->assertNotFound();
    }

    public function test_external_players_wait_for_a_click_and_direct_videos_have_native_controls(): void
    {
        $settings = Setting::factory()->create(['showreel' => 'https://vimeo.com/1234', 'portrait' => '/storage/portrait.webp']);
        $project = Project::factory()->create(['video' => 'https://youtu.be/Ab1_qT-VR99']);
        $this->get('/')->assertSee('player.vimeo.com/video/1234')->assertDontSee('<iframe', false)
            ->assertSee('/storage/portrait.webp')->assertSee('Afspelen via Vimeo');
        $this->get(route('projects.show', $project->slug))->assertSee('youtube-nocookie.com/embed/Ab1_qT-VR99')->assertDontSee('<iframe', false);
        $settings->update(['showreel' => 'https://media.example.test/film.mp4']);
        $this->get('/')->assertSee('data-preview muted playsinline', false)->assertDontSee('data-loop')
            ->assertSee('controls playsinline', false);
    }
}
