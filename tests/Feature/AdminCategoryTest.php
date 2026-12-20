<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_category_management_requires_an_administrator(): void
    {
        $category = Category::factory()->create();
        $this->get(route('admin.categories.index'))->assertRedirectToRoute('login');
        $this->post(route('admin.categories.store'))->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->get(route('admin.categories.create'))->assertForbidden();
        $this->get(route('admin.categories.edit', $category))->assertForbidden();
        $this->post(route('admin.categories.store'))->assertForbidden();
        $this->put(route('admin.categories.update', $category))->assertForbidden();
        $this->delete(route('admin.categories.destroy', $category))->assertForbidden();
        $this->assertModelExists($category);
    }

    public function test_the_four_initial_filters_work_even_before_publication(): void
    {
        $names = ['Fotografie', 'Camerawerk', 'Videomontage', 'Liveproductie'];
        $this->get('/')->assertOk()->assertViewHas('categories', fn ($categories) => $categories->all() === $names)
            ->assertSeeInOrder(array_map(fn ($name) => '?categorie='.$name.'#portfolio', $names));
        $this->get('/?categorie=Fotografie')->assertOk()->assertSeeText('nog geen projecten');

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = Category::query()->where('name', 'Fotografie')->sole();
        $this->put(route('admin.categories.update', $category), ['name' => 'Fotografie'])->assertValid();
        $this->get('/?categorie=Fotografie')->assertOk();
        $this->put(route('admin.categories.update', $category), ['name' => 'Portretten'])->assertValid();
        $this->get('/')->assertDontSee('?categorie=Fotografie')->assertDontSee('?categorie=Portretten');
    }

    public function test_admin_can_create_an_empty_category_and_use_it_in_the_project_editor(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.index'))->assertOk()->assertSee(route('admin.categories.index'));
        $this->get(route('admin.categories.index'))->assertOk()->assertSee(route('admin.categories.create'));
        $this->get(route('admin.categories.create'))->assertOk()->assertSee('Categorienaam');
        $this->post(route('admin.categories.store'), ['name' => '  Sport  &   spel  ', 'show_when_empty' => true])
            ->assertValid()->assertRedirectToRoute('admin.categories.index');
        $category = Category::query()->where('name', 'Sport & spel')->sole();
        $this->assertFalse($category->show_when_empty);
        $this->get(route('admin.categories.index'))->assertSee($category->name)->assertSee('0 projecten');
        $this->get(route('admin.projects.create'))->assertSee('<option value="Sport &amp; spel">', false);
        $this->get('/')->assertDontSee($category->name);

        $data = ['title' => 'Laatste minuut', 'role' => 'Camera', 'description' => 'Avondwedstrijd.', 'category' => 'SPORT & spel'];
        $this->post(route('admin.projects.store'), [...$data, 'is_published' => '0'])->assertValid();
        $project = Project::query()->sole();
        $this->assertSame($category->name, $project->category);
        $this->get('/')->assertDontSee($category->name);
        $this->get(route('home', ['categorie' => $category->name]))->assertNotFound();
        $this->put(route('admin.projects.update', $project), [...$data, 'is_published' => '1'])->assertValid();
        $this->get(route('home', ['categorie' => $category->name]))->assertOk()->assertSeeText($project->title);
    }

    public function test_project_editor_creates_categories_and_renaming_includes_drafts(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['title' => 'Start', 'role' => 'Camera', 'description' => 'Livepodium.', 'category' => 'Muziek', 'is_published' => '1'];
        $this->post(route('admin.projects.store'), $data)->assertValid()->assertRedirectToRoute('admin.index');
        $category = Category::query()->where('name', 'Muziek')->sole();
        $published = Project::query()->sole();
        $draft = Project::factory()->draft()->create(['title' => 'Besloten', 'category' => 'Muziek']);
        $other = Project::factory()->create(['category' => 'Camerawerk']);
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('2 projecten');
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Muziek')->assertDontSeeText('Definitief verwijderen');
        $this->put(route('admin.categories.update', $category), ['name' => 'Concerten'])
            ->assertValid()->assertRedirectToRoute('admin.categories.index');
        $this->assertSame('Concerten', $published->refresh()->category);
        $this->assertSame('Concerten', $draft->refresh()->category);
        $this->assertSame('Camerawerk', $other->refresh()->category);
        $this->get('/?categorie=Concerten')->assertOk()->assertSee($published->title)->assertDontSee($draft->title);
        $this->get('/?categorie=Muziek')->assertNotFound();

        $this->put(route('admin.projects.update', $published), [...$data, 'category' => 'Sport'])->assertValid();
        $this->get('/')->assertDontSee('Concerten')->assertSee('?categorie=Sport');
        $this->delete(route('admin.categories.destroy', $category))->assertInvalid('name');
        $this->assertModelExists($category);
        $this->assertSame('Concerten', $draft->refresh()->category);
        $this->put(route('admin.projects.update', $draft), [...$data, 'is_published' => '0', 'category' => 'Sport'])->assertValid();
        $this->get(route('admin.categories.edit', $category))->assertSeeText('Definitief verwijderen');
        $this->delete(route('admin.categories.destroy', $category))->assertRedirectToRoute('admin.categories.index');
        $this->assertModelMissing($category);
        $this->assertModelExists($draft);
    }

    public function test_invalid_or_duplicate_names_cannot_change_existing_projects(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = Category::factory()->create(['name' => 'Caféconcert']);
        $project = Project::factory()->create(['category' => $category->name]);
        foreach (['', [], 'ALLES', "\u{3164}", "naam\nregel", str_repeat('x', 81)] as $name) {
            $this->post(route('admin.categories.store'), ['name' => $name])->assertInvalid('name');
            $this->post(route('admin.projects.store'), ['category' => $name])->assertInvalid('category');
        }

        $this->post(route('admin.categories.store'), ['name' => ' CAFÉCONCERT '])->assertInvalid('name');
        $this->put(route('admin.categories.update', $category), ['name' => 'fotografie'])->assertInvalid('name');
        $this->assertSame('Caféconcert', $project->refresh()->category);
        $this->assertSame('Caféconcert', $category->refresh()->name);
        $this->assertDatabaseCount(Category::class, 5);
    }

    public function test_existing_project_categories_are_preserved_and_case_variants_share_a_filter(): void
    {
        $public = Project::factory()->create(['category' => 'Fotografie']);
        $draft = Project::factory()->draft()->create(['category' => 'Camerawerk']);
        Project::query()->whereKey($public->id)->update(['category' => 'Op locatie']);
        Project::query()->whereKey($draft->id)->update(['category' => 'op  locatie']);
        $migration = require database_path('migrations/2026_12_20_181105_populate_project_categories.php');
        $migration->up();
        $this->assertDatabaseCount(Category::class, 5);
        $this->assertSame('Op locatie', $public->refresh()->category);
        $this->assertSame('Op locatie', $draft->refresh()->category);
        $this->get('/?categorie=Op%20locatie')->assertOk()->assertSeeText($public->title)->assertDontSee($draft->title);
    }
}
