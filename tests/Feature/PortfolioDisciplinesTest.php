<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PortfolioDisciplinesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_photography_leads_services_and_contact_choices_with_a_still_camera(): void
    {
        $this->seed();
        $page = HTMLDocument::createFromString($this->get('/')->assertOk()->getContent(), LIBXML_NOERROR);
        $services = $page->querySelectorAll('#diensten summary');
        $this->assertSame('Fotografie', trim($services->item(0)->textContent));
        $this->assertSame('Camerawerk', trim($services->item(1)->textContent));
        $this->assertNotNull($page->querySelector('#diensten details:first-child[open] summary svg:first-child circle'));
        $this->assertSame('Fotografie', $page->querySelector('#service_id option:nth-child(2)')->textContent);
        $this->assertSame(['Liveproductie', 'Camerawerk', 'Videomontage'], Project::orderBy('id')->pluck('category')->all());
    }

    public function test_share_titles_follow_the_brand_including_after_an_admin_edit(): void
    {
        $this->seed();
        foreach (['Nils Truyts Foto/Videografie', 'Mijn eigen merk'] as $brand) {
            Setting::current()->update(['brand' => $brand]);
            $this->get('/')->assertOk()->assertSee('<title>'.$brand.'</title>', false)
                ->assertSee('property="og:title" content="'.$brand.'"', false)
                ->assertSee('name="twitter:title" content="'.$brand.'"', false)
                ->assertDontSee('| Film en liveproductie');
        }
    }

    public function test_home_share_preview_is_independent_of_the_visible_intro(): void
    {
        $this->seed();
        $intro = 'Van liveproducties tot documentaires.';
        Setting::current()->update(['intro' => $intro]);
        $description = 'Bekijk de foto’s en video’s van Nils Truyts en ontdek zijn werk als cameraman en monteur.';

        foreach (['/', '/?v=2'] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeText($intro)
                ->assertSee('name="description" content="'.$description.'"', false)
                ->assertSee('property="og:description" content="'.$description.'"', false)
                ->assertSee('name="twitter:description" content="'.$description.'"', false)
                ->assertSee('property="og:image" content="'.url('/images/nils-truyts-portfolio.png').'"', false)
                ->assertSee('name="twitter:image" content="'.url('/images/nils-truyts-portfolio.png').'"', false);
        }
    }

    public function test_upgrade_keeps_custom_descriptions_links_and_project_urls(): void
    {
        $migration = require database_path('migrations/2026_12_20_180000_align_portfolio_disciplines.php');
        Service::factory()->create(['title' => 'Camerawerk']);
        $photo = Service::factory()->create(['title' => 'Fotoreportage', 'description' => 'Mijn eigen fototekst.']);
        $sport = Project::factory()->create(['title' => 'Eendracht Aalst', 'category' => 'Sport', 'video' => 'https://youtu.be/Ab1_qT-VR99']);
        $film = Project::factory()->create(['title' => 'Filmopleiding', 'category' => 'Schoolprojecten']);
        $film->update(['title' => 'Mijn eigen titel']);
        $other = Project::factory()->create(['title' => 'Mijn reportage', 'category' => 'Sport']);

        $migration->up();
        $this->assertSame('Fotografie', Service::inDisplayOrder()->firstOrFail()->title);
        $this->assertSame('Mijn eigen fototekst.', $photo->refresh()->description);
        $this->assertSame('Liveproductie', $sport->refresh()->category);
        $this->assertSame('https://youtu.be/Ab1_qT-VR99', $sport->video);
        $this->assertSame('Videomontage', $film->refresh()->category);
        $this->assertSame('filmopleiding', $film->slug);
        $this->assertSame('Mijn eigen titel', $film->title);
        $this->assertSame('Sport', $other->refresh()->category);

        $sport->update(['category' => 'Camerawerk']);
        $migration->up();
        $this->assertSame('Camerawerk', $sport->refresh()->category);
    }

    public function test_youtube_channels_are_project_links_and_never_used_as_embeds_or_showreels(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $url = 'https://www.youtube.com/@ClubTV/videos?view=0';
        $fields = [
            'title' => 'Voetbal', 'category' => 'Liveproductie', 'role' => 'Camerawerk',
            'description' => 'Wedstrijdverslag', 'is_published' => '1', 'video' => $url,
        ];
        $this->post(route('admin.projects.store'), $fields)->assertValid()->assertRedirectToRoute('admin.index');
        $this->get(route('projects.show', 'voetbal'))->assertOk()
            ->assertSee('href="'.$url.'"', false)->assertSeeText('Bekijk het YouTube-kanaal')
            ->assertDontSee(['data-embed', '<video', '<iframe'], false);

        $this->put(route('admin.settings.update'), ['showreel' => $url])->assertInvalid('showreel');
        $this->post(route('admin.projects.store'), [
            ...$fields, 'video' => '/storage/showreels/'.str_repeat('a', 40).'.mp4',
        ])->assertInvalid('video');
    }
}
