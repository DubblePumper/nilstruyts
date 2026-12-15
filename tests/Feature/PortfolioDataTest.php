<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PortfolioDataTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_installation_preserves_later_edits_and_deletions(): void
    {
        $this->seed();

        $this->assertSame(
            ['eendracht-aalst', 'rode-kruis-ninove', 'filmopleiding'],
            Project::published()->orderBy('id')->pluck('slug')->all(),
        );
        $this->assertDatabaseCount(Service::class, 4);
        $this->assertDatabaseCount(User::class, 0);
        $this->assertDatabaseCount(ContactMessage::class, 0);

        Setting::current()->update(['brand' => 'Mijn portfolio']);
        Project::query()->firstOrFail()->delete();
        Service::query()->firstOrFail()->update(['title' => 'Montage op locatie']);

        $this->seed();

        $this->assertDatabaseCount(Setting::class, 1);
        $this->assertSame('Mijn portfolio', Setting::current()->brand);
        $this->assertDatabaseCount(Project::class, 2);
        $this->assertDatabaseCount(Service::class, 4);
        $this->assertSame('Montage op locatie', Service::query()->firstOrFail()->title);
    }

    public function test_v4_copy_replaces_only_unchanged_defaults_and_preserves_later_edits(): void
    {
        $migration = require database_path('migrations/2026_12_15_211506_restore_v4_default_portfolio_copy.php');
        $original = [
            'intro' => 'Ik ben Nils Truyts, videograaf en editor. Van live sport tot documentaire, ik verzorg het camerawerk en de montage.',
            'about' => 'Ik ben Nils Truyts. Na vier jaar filmopleiding studeer ik nu Podium- en Eventtechnieken aan het RITCS in Brussel. Bij Eendracht Aalst sta ik achter de camera voor de livestreams van wedstrijden. Langs de zijlijn telt elke seconde. In de montagekamer neem ik juist de tijd om het ritme van een verhaal te vinden.',
        ];
        $v4 = [
            'intro' => 'Videograaf, cameramaker en editor. Van live sport tot documentaire en creatieve filmprojecten.',
            'about' => 'Ik ben Nils Truyts, student Podium- en Eventtechnieken aan het RITCS in Brussel. Na vier jaar filmopleiding bouw ik verder aan mijn ervaring in camerawerk, montage en liveproductie, onder meer bij Eendracht Aalst.',
        ];

        $this->seed();
        $this->assertSame($v4, Setting::current()->only(['intro', 'about']));

        $settings = Setting::factory()->create($original);
        $expected = array_replace($settings->fresh()->getRawOriginal(), $v4);
        $customIntro = Setting::factory()->create([...$original, 'intro' => $original['intro'].' Welkom!']);
        $customAbout = Setting::factory()->create([...$original, 'about' => 'Mijn eigen tekst.']);

        $migration->up();
        $this->assertSame($expected, $settings->refresh()->getRawOriginal());
        $this->assertSame($original['intro'].' Welkom!', $customIntro->refresh()->intro);
        $this->assertSame($v4['about'], $customIntro->about);
        $this->assertSame($v4['intro'], $customAbout->refresh()->intro);
        $this->assertSame('Mijn eigen tekst.', $customAbout->about);

        $settings->update(['intro' => 'Mijn nieuwe intro.']);
        $migration->up();
        $migration->down();
        $this->assertSame(['intro' => 'Mijn nieuwe intro.', 'about' => $v4['about']], $settings->refresh()->only(['intro', 'about']));
    }

    public function test_settings_can_be_read_before_seeding_without_a_write(): void
    {
        $settings = Setting::current();

        $this->assertSame('Verhalen in beweging.', $settings->tagline);
        $this->assertNull($settings->showreel);
        $this->assertDatabaseCount(Setting::class, 0);
    }

    public function test_projects_get_unique_and_stable_slugs_and_drafts_remain_private(): void
    {
        $first = Project::factory()->create(['title' => 'Première!']);
        $second = Project::factory()->draft()->create(['title' => 'Premiere']);
        $third = Project::factory()->draft()->create(['title' => '🎬']);
        $first->update(['title' => 'Hernoemd']);

        $this->assertSame('premiere', $first->refresh()->slug);
        $this->assertSame('premiere-2', $second->slug);
        $this->assertSame('project', $third->slug);
        $this->assertFalse((new Project)->is_published);
        $this->assertSame([$first->id], Project::published()->pluck('id')->all());
    }

    public function test_inbox_details_are_encrypted_at_rest_and_excluded_from_serialization(): void
    {
        $message = ContactMessage::factory()->create();
        $stored = $message->fresh();

        foreach (['name', 'email', 'message'] as $field) {
            $this->assertNotSame($message->$field, $stored->getRawOriginal($field));
            $this->assertSame($message->$field, $stored->$field);
            $this->assertArrayNotHasKey($field, $stored->toArray());
        }
    }
}
