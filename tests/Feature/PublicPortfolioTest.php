<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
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
        $this->get('/privacy')->assertOk()->assertSee('Cookies');
        $this->get('/beheer/inloggen')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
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
        $this->get('/projecten/'.$draft->slug)->assertNotFound()->assertSee('Pagina niet gevonden.');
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
        $this->get('/')->assertSee('data-loop muted playsinline loop', false)->assertSee('controls playsinline', false);
    }
}
