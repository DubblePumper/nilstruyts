<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectGalleryTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const array FIELDS = [
        'title' => 'Langs de lijn', 'category' => 'Camerawerk', 'role' => 'Camera',
        'description' => 'Een avondwedstrijd.', 'is_published' => '1',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_gallery_works_with_and_without_video_and_handles_additions_edits_and_deletions(): void
    {
        $this->get(route('admin.projects.create'))->assertOk()->assertSee('name="gallery_upload[]"', false);
        $this->post(route('admin.projects.store'), [
            ...self::FIELDS,
            'video' => 'https://example.test/film.mp4',
            'gallery_upload' => [UploadedFile::fake()->image('eerste.png'), UploadedFile::fake()->image('tweede.jpg')],
            'new_gallery_alt' => ['De aftrap', 'Goal!'],
        ])->assertValid()->assertRedirectToRoute('admin.index');

        $project = Project::query()->sole();
        $this->assertCount(2, $project->gallery);
        [$first, $second] = array_keys($project->gallery);
        foreach ($project->gallery as $photo) {
            $this->assertMatchesRegularExpression('#^/storage/portfolio/[a-zA-Z0-9]{40}\.webp$#', $photo['url']);
            $bytes = Storage::disk('public')->get(Str::after($photo['url'], '/storage/'));
            $this->assertSame('image/webp', getimagesizefromstring($bytes)['mime']);
        }
        $show = route('projects.show', $project->slug);
        $cover = $project->gallery[$first]['url'];
        $this->get('/')->assertOk()->assertSee($cover);
        $this->get(route('admin.index'))->assertOk()->assertSee($cover);
        $this->get($show)->assertOk()
            ->assertSee('property="og:image" content="'.url($cover).'"', false)
            ->assertSee('property="og:image:alt" content="De aftrap"', false)
            ->assertDontSee('property="og:image:type" content="image/png"', false)
            ->assertSeeInOrder(['Over het project', 'Mijn rol', '<video', 'id="foto-1"', 'alt="De aftrap"', 'href="#foto-2"', 'alt="Goal!"'], false);

        $this->get(route('admin.projects.edit', $project))->assertOk()->assertSee('De aftrap')->assertSee('Goal!');
        $this->put(route('admin.projects.update', $project), [
            ...self::FIELDS, 'video' => '', 'remove_gallery' => [$first],
            'gallery_alt' => [$second => 'Schot op <doel>'],
            'gallery_upload' => [UploadedFile::fake()->image('derde.png')],
        ])->assertValid()->assertRedirectToRoute('admin.index');
        Storage::disk('public')->assertMissing(Str::after($project->gallery[$first]['url'], '/storage/'));
        $this->assertCount(2, $project->refresh()->gallery);
        $this->get('/')->assertSee($project->gallery[$second]['url'])->assertDontSee($cover);
        $this->get($show)->assertOk()->assertDontSee('<video', false)->assertDontSee('De aftrap')
            ->assertSee('Schot op <doel>')->assertDontSee('<doel>', false)->assertSee('id="foto-2"', false);

        $this->put(route('admin.projects.update', $project), [
            ...self::FIELDS, 'is_published' => '0',
        ])->assertValid();
        $this->assertCount(2, $project->refresh()->gallery);
        $this->get($show)->assertNotFound();
        $this->delete(route('admin.projects.destroy', $project))->assertRedirectToRoute('admin.index');
        Storage::disk('public')->assertDirectoryEmpty('portfolio');
    }

    public function test_invalid_or_excessive_uploads_cannot_partially_save_a_project(): void
    {
        $this->post(route('admin.projects.store'), [
            ...self::FIELDS,
            'gallery_upload' => [
                UploadedFile::fake()->image('geldig.png'),
                UploadedFile::fake()->createWithContent('vals.jpg', '<svg></svg>'),
                UploadedFile::fake()->image('groot.png')->size(2049),
                UploadedFile::fake()->image('breed.png', 4097, 3),
            ],
        ])->assertInvalid(['gallery_upload.1', 'gallery_upload.2', 'gallery_upload.3']);
        $this->post(route('admin.projects.store'), [
            ...self::FIELDS,
            'gallery_upload' => array_fill(0, 11, UploadedFile::fake()->image('foto.jpg')),
        ])->assertInvalid('gallery_upload');
        $this->assertDatabaseCount(Project::class, 0);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_a_full_gallery_rejects_an_extra_photo_and_cleans_up_the_pending_cover(): void
    {
        $gallery = [];
        for ($i = 0; $i < Project::GALLERY_LIMIT; $i++) {
            $id = Str::random(40);
            $gallery[$id] = ['url' => '/storage/portfolio/'.$id.'.webp', 'alt' => null];
        }
        $project = Project::factory()->create(['gallery' => $gallery, 'image' => '/images/sport.webp']);
        $update = route('admin.projects.update', $project);
        $this->put($update, [
            ...self::FIELDS,
            'image_upload' => UploadedFile::fake()->image('cover.png'),
            'gallery_upload' => [UploadedFile::fake()->image('extra.jpg')],
        ])->assertInvalid('gallery_upload');
        $this->assertSame('/images/sport.webp', $project->refresh()->image);
        $this->assertSame($gallery, $project->gallery);
        Storage::disk('public')->assertDirectoryEmpty('portfolio');

        $this->put($update, [
            ...self::FIELDS,
            'remove_gallery' => [array_key_first($gallery)],
            'gallery_upload' => [UploadedFile::fake()->image('vervanging.jpg')],
        ])->assertValid();
        $this->assertCount(Project::GALLERY_LIMIT, $project->refresh()->gallery);
        $this->assertArrayNotHasKey(array_key_first($gallery), $project->gallery);
    }

    public function test_only_own_gallery_photos_can_be_changed_and_only_by_an_administrator(): void
    {
        $this->post(route('admin.projects.store'), [
            ...self::FIELDS, 'gallery_upload' => [UploadedFile::fake()->image('foto.jpg')],
        ])->assertValid();
        $project = Project::query()->sole();
        $photo = array_key_first($project->gallery);
        $other = Project::factory()->create();
        $this->put(route('admin.projects.update', $other), [
            ...self::FIELDS, 'remove_gallery' => [$photo], 'gallery_alt' => [$photo => 'Vervangen'],
        ])->assertInvalid(['remove_gallery.0', 'gallery_alt']);
        $this->actingAs(User::factory()->create());
        $this->put(route('admin.projects.update', $project), [
            ...self::FIELDS, 'remove_gallery' => [$photo],
        ])->assertForbidden();
        $this->assertCount(1, $project->refresh()->gallery);
        Storage::disk('public')->assertExists(Str::after($project->gallery[$photo]['url'], '/storage/'));
    }
}
