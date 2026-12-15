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
