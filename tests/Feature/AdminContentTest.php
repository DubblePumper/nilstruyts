<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_create_publish_edit_and_remove_a_project_and_its_reencoded_image(): void
    {
        Storage::fake('public');
        $this->get(route('admin.projects.create'))->assertOk()->assertSee('Nieuw project');
        $fields = [
            'title' => 'Eerste project', 'role' => 'Editor', 'description' => 'Een reportage.',
            'category' => 'Sport', 'year' => '2025', 'video' => 'https://example.test/film.mp4',
        ];
        $this->post(route('admin.projects.store'), [
            ...$fields,
            'slug' => 'override',
            'is_published' => '0',
            'image_upload' => UploadedFile::fake()->image('naam.png', 2048, 1024),
        ])->assertValid()->assertRedirectToRoute('admin.index');

        $project = Project::query()->sole();
        $this->assertFalse($project->is_published);
        $this->assertSame('eerste-project', $project->slug);
        $this->assertMatchesRegularExpression('#^/storage/portfolio/[a-zA-Z0-9]{40}\.webp$#', $project->image);
        $path = Str::after($project->image, '/storage/');
        $image = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame('image/webp', $image['mime']);
        $this->assertSame(1920, $image[0]);
        $this->assertSame(960, $image[1]);

        $this->get(route('admin.projects.edit', $project))->assertOk()->assertSee($project->title);
        $this->put(route('admin.projects.update', $project), [
            ...$fields, 'title' => 'Eindmontage', 'image' => '', 'is_published' => '1',
        ])->assertRedirectToRoute('admin.index');
        $this->assertTrue($project->refresh()->is_published);
        $this->assertSame('/storage/'.$path, $project->image);
        $this->get(route('admin.index'))->assertOk()->assertSee('Eindmontage')->assertSee(route('projects.show', $project->slug));
        $this->delete(route('admin.projects.destroy', $project))->assertRedirectToRoute('admin.index');
        $this->assertModelMissing($project);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_unsupported_uploads_and_invalid_fields_do_not_update_the_project(): void
    {
        Storage::fake('public');
        $project = Project::factory()->create(['title' => 'Opname', 'image' => '/images/sport.webp']);
        $this->put(route('admin.projects.update', $project), [
            'category' => 'Reportage',
            'description' => str_repeat('X', 5001),
            'year' => '1234',
            'image' => 'http://example.test/cover.jpg',
            'video' => 'https://example.test/not-a-video',
            'image_upload' => UploadedFile::fake()->createWithContent('foto.jpg', '<svg></svg>'),
        ])->assertInvalid(['title', 'role', 'is_published', 'description', 'year', 'image', 'image_upload', 'video']);
        $this->assertSame('Opname', $project->refresh()->title);
        $this->assertSame('/images/sport.webp', $project->image);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_site_settings_support_local_and_external_images_and_removal(): void
    {
        Storage::fake('public');
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Profielfoto');
        $fields = [
            'brand' => 'Filmcollectief', 'tagline' => 'In beeld.', 'intro' => 'Welkom',
            'about' => 'Filmmaker', 'email' => 'hello@example.test', 'phone' => '+32 450 00 00 00',
            'domain' => 'example.test', 'showreel' => 'https://youtu.be/abcdefghijk',
        ];
        $this->put(route('admin.settings.update'), [
            ...$fields, 'logo' => '', 'portrait_upload' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertValid()->assertRedirectToRoute('admin.settings.edit');
        $settings = Setting::query()->sole();
        $this->assertSame('Filmcollectief', $settings->brand);
        $this->assertSame('/logo.webp', $settings->logo);
        $portrait = Str::after($settings->portrait, '/storage/');
        Storage::disk('public')->assertExists($portrait);

        $this->put(route('admin.settings.update'), [
            ...$fields,
            'portrait' => 'https://example.test/portrait.jpg',
            'remove_portrait' => '1',
            'phone' => 'bel',
            'domain' => 'https://example.test/',
            'logo' => 'https://user@example.test/picture.png',
        ])->assertInvalid(['remove_portrait', 'phone', 'domain', 'logo']);
        Storage::disk('public')->assertExists($portrait);

        $this->put(route('admin.settings.update'), [
            ...$fields, 'logo' => 'https://example.test/beeld.png', 'remove_portrait' => '1',
        ])->assertValid()->assertRedirectToRoute('admin.settings.edit');
        $this->assertSame('https://example.test/beeld.png', $settings->refresh()->logo);
        $this->assertNull($settings->portrait);
        Storage::disk('public')->assertMissing($portrait);
    }

    public function test_admin_can_manage_services_and_read_or_delete_messages(): void
    {
        $this->get(route('admin.services.create'))->assertOk();
        $data = ['title' => 'Montage', 'description' => 'Film en sport.'];
        $this->post(route('admin.services.store'), $data)->assertRedirectToRoute('admin.services.index');
        $service = Service::query()->sole();
        $this->get(route('admin.services.edit', $service))->assertOk()->assertSee('Montage');
        $this->put(route('admin.services.update', $service), [...$data, 'title' => 'Filmwerk'])->assertValid();
        $this->get(route('admin.services.index'))->assertOk()->assertSee('Filmwerk');
        $this->delete(route('admin.services.destroy', $service))->assertRedirectToRoute('admin.services.index');
        $this->assertModelMissing($service);

        $message = ContactMessage::factory()->create(['message' => '<strong>Hallo</strong>']);
        $this->get(route('admin.messages.index'))->assertOk()->assertSee($message->message)->assertDontSee($message->message, false);
        $this->delete(route('admin.messages.destroy', $message))->assertRedirectToRoute('admin.messages.index');
        $this->assertModelMissing($message);
    }
}
