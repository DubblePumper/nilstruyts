<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProjectOrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_upgrade_preserves_existing_order_and_retries_keep_the_administrators_changes(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $migration = require database_path('migrations/2026_12_20_185911_initialize_project_sort_order.php');
        $first = Project::factory()->create();
        $draft = Project::factory()->draft()->create();
        $last = Project::factory()->create();
        Project::query()->update(['sort_order' => 0]);

        $migration->up();
        $this->assertSame(3, Project::query()->where('sort_order', '>', 0)->distinct()->count('sort_order'));
        $this->assertProjectOrder(route('admin.index'), [$first->id, $draft->id, $last->id]);
        $this->assertProjectOrder(route('home'), [$first->id, $last->id]);

        $url = route('admin.projects.move', $first);
        $this->patch($url, ['position' => 3])->assertValid()->assertRedirect();
        $this->patch($url, ['position' => 3])->assertValid()->assertRedirect();
        $migration->up();
        $this->assertProjectOrder(route('admin.index'), [$draft->id, $last->id, $first->id]);
        $this->assertProjectOrder(route('home'), [$last->id, $first->id]);
    }

    public function test_only_an_administrator_can_move_projects(): void
    {
        $projects = Project::factory()->count(2)->create();
        $url = route('admin.projects.move', $projects->last());

        $this->patch($url, ['position' => 1])->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->patch($url, ['position' => 1])->assertForbidden();
        $this->assertProjectOrder(route('home'), $projects->modelKeys());
    }

    public function test_invalid_positions_missing_projects_and_a_no_op_leave_the_order_unchanged(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $projects = Project::factory()->count(3)->create();
        $url = route('admin.projects.move', $projects[1]);
        foreach ([null, 0, -1, 4, '1.5', 'bovenaan', [1]] as $position) {
            $this->patch($url, ['position' => $position])->assertInvalid('position');
        }
        $this->patch(route('admin.projects.move', 9999), ['position' => 1])->assertNotFound();
        $this->patch($url, ['position' => '2'])->assertValid()->assertRedirect();
        $this->assertProjectOrder(route('admin.index'), $projects->modelKeys());
        $this->assertProjectOrder(route('home'), $projects->modelKeys());
    }

    public function test_moving_a_project_updates_the_portfolio_filters_montage_and_next_links_without_publishing_drafts(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $first = Project::factory()->create(['title' => 'Portret', 'category' => 'Fotografie', 'image' => '/storage/portret.webp']);
        $film = Project::factory()->create(['title' => 'Concert', 'category' => 'Camerawerk', 'image' => '/storage/concert.webp']);
        $draft = Project::factory()->draft()->create(['title' => 'Conceptopname', 'category' => 'Fotografie', 'image' => '/storage/concept.webp']);
        $reportage = Project::factory()->create(['title' => 'Reportage', 'category' => 'Fotografie', 'image' => '/storage/reportage.webp']);
        $last = Project::factory()->create(['title' => 'Festival', 'category' => 'Camerawerk', 'image' => '/storage/festival.webp']);

        $this->patch(route('admin.projects.move', $reportage), ['position' => '1'])->assertValid()->assertRedirect();
        $this->patch(route('admin.projects.move', $draft), ['position' => 2])->assertValid()->assertRedirect();

        $order = [$reportage->id, $first->id, $film->id, $last->id];
        $this->assertProjectOrder(route('admin.index'), [$reportage->id, $draft->id, $first->id, $film->id, $last->id]);
        $this->get('/')->assertOk()->assertDontSee([$draft->title, $draft->image])
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === $order)
            ->assertViewHas('spotlights', fn ($projects) => $projects->modelKeys() === array_slice($order, 0, 3))
            ->assertSeeInOrder(['<h3>Reportage</h3>', '<h3>Portret</h3>', '<h3>Concert</h3>', '<h3>Festival</h3>'], false);
        $this->assertProjectOrder(route('home', ['categorie' => 'Fotografie']), [$reportage->id, $first->id]);
        $this->get(route('projects.show', $draft->slug))->assertNotFound();
        foreach ([[$reportage, $first], [$first, $film], [$film, $last], [$last, $reportage]] as [$current, $next]) {
            $this->get(route('projects.show', $current->slug))->assertOk()
                ->assertViewHas('next', fn ($project) => $project->is($next));
        }
    }

    public function test_a_project_can_cross_page_boundaries_in_both_directions(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $projects = Project::factory()->count(13)->create();
        $ids = $projects->modelKeys();
        $url = route('admin.projects.move', $projects->last());

        $this->patch($url, ['position' => 1])->assertValid()->assertRedirectContains(route('admin.index'));
        foreach (['admin.index', 'home'] as $route) {
            $this->assertProjectOrder(route($route), [$ids[12], ...array_slice($ids, 0, 11)]);
            $this->assertProjectOrder(route($route, ['page' => 2]), [$ids[11]]);
        }

        $this->patch($url, ['position' => 13])->assertValid()->assertRedirectContains(route('admin.index', ['page' => 2]));
        foreach (['admin.index', 'home'] as $route) {
            $this->assertProjectOrder(route($route), array_slice($ids, 0, 12));
            $this->assertProjectOrder(route($route, ['page' => 2]), [$ids[12]]);
        }
    }

    public function test_deletion_and_new_projects_preserve_the_chosen_order_and_positions_remain_usable(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        [$first, $second, $third, $fourth] = Project::factory()->count(4)->create();
        $this->delete(route('admin.projects.destroy', $second))->assertRedirect();
        $this->patch(route('admin.projects.move', $fourth), ['position' => 2])->assertValid()->assertRedirect();
        $this->assertProjectOrder(route('home'), [$first->id, $fourth->id, $third->id]);

        $new = Project::factory()->create();
        $this->assertProjectOrder(route('home'), [$first->id, $fourth->id, $third->id, $new->id]);
        $this->patch(route('admin.projects.move', $first), ['position' => 3])->assertValid()->assertRedirect();
        $this->assertProjectOrder(route('home'), [$fourth->id, $third->id, $first->id, $new->id]);
    }

    /** @param list<int> $expectedIds */
    private function assertProjectOrder(string $url, array $expectedIds): void
    {
        $projects = $this->get($url)->assertOk()->viewData('projects');
        $this->assertSame($expectedIds, $projects->pluck('id')->all());
    }
}
