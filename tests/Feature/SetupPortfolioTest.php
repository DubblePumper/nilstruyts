<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use Tests\TestCase;

class SetupPortfolioTest extends TestCase
{
    public function test_setup_is_local_only_and_preserves_existing_content_and_key(): void
    {
        $this->artisan('portfolio:setup')->assertFailed();
        config([
            'database.default' => 'setup_fixture',
            'database.connections.setup_fixture' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        $this->app->detectEnvironment(fn () => 'local');
        $key = config('app.key');
        $this->assertNotEmpty($key);
        $this->artisan('portfolio:setup')->assertSuccessful();
        $this->assertDatabaseCount(Project::class, 3);
        Setting::current()->update(['brand' => 'Aangepast']);
        $this->artisan('portfolio:setup')->assertSuccessful();
        $this->assertSame('Aangepast', Setting::current()->brand);
        $this->assertTrue(hash_equals($key, config('app.key')));
    }
}
