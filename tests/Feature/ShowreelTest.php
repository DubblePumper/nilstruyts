<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShowreelTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const array FIELDS = [
        'brand' => 'Nils Truyts', 'tagline' => 'In beeld.', 'intro' => 'Welkom',
        'about' => 'Fotograaf', 'email' => 'hello@example.test', 'showreel' => '',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_an_uploaded_showreel_appears_in_the_banner_and_survives_unrelated_changes(): void
    {
        Setting::factory()->create(['showreel' => 'https://vimeo.com/1234']);
        $this->get(route('admin.settings.edit'))->assertOk()
            ->assertSee('https://vimeo.com/1234')->assertSee('name="showreel_upload"', false)
            ->assertSeeText('De banner herhaalt de eerste 20 seconden zonder geluid.');

        $this->put(route('admin.settings.update'), [
            ...self::FIELDS, 'showreel_upload' => $this->mp4(),
        ])->assertValid()->assertRedirectToRoute('admin.settings.edit');

        $url = Setting::current()->showreel;
        $this->assertMatchesRegularExpression('#^/storage/showreels/[a-zA-Z0-9]{40}\.mp4$#D', $url);
        $path = Str::after($url, '/storage/');
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['class="hero"', 'data-preview muted playsinline loop data-preview-seconds="20"', 'href="'.$url.'"', 'data-toggle-preview', '<dialog id="showreel"', 'controls playsinline', 'id="portfolio"'], false)
            ->assertDontSee('data-skip-preview')
            ->assertDontSee('<section id="showreel"', false)->assertDontSee('data-open-montage');

        $this->get(route('admin.settings.edit'))->assertSee('name="remove_showreel"', false)->assertSee($url);
        $this->put(route('admin.settings.update'), self::FIELDS)->assertValid();
        $this->assertSame($url, Setting::current()->showreel);
        Storage::disk('public')->assertExists($path);

        $this->put(route('admin.settings.update'), [...self::FIELDS, 'remove_showreel' => '1'])->assertValid();
        $this->assertNull(Setting::current()->showreel);
        Storage::disk('public')->assertMissing($path);
        $this->get('/')->assertDontSee('data-preview')->assertDontSee('data-open-showreel');
    }

    public function test_replacing_a_local_showreel_cleans_up_only_the_replaced_file(): void
    {
        $other = 'portfolio/'.Str::random(40).'.webp';
        Storage::disk('public')->put($other, 'foto');
        $route = route('admin.settings.update');
        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4()])->assertValid();
        $original = Str::after(Setting::current()->showreel, '/storage/');
        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4()])->assertValid();
        Storage::disk('public')->assertMissing($original)->assertCount('showreels', 1);
        $this->put($route, [...self::FIELDS, 'showreel' => 'https://vimeo.com/4567'])->assertValid();
        Storage::disk('public')->assertDirectoryEmpty('showreels')->assertExists($other);
        $this->get('/')->assertSee('https://vimeo.com/4567')->assertDontSee('data-preview');
    }

    public function test_invalid_or_conflicting_uploads_leave_the_showreel_unchanged(): void
    {
        $current = 'https://vimeo.com/1234';
        Setting::factory()->create(['showreel' => $current]);
        $route = route('admin.settings.update');
        foreach ([
            $this->mp4('reel.php'),
            $this->mp4()->mimeType('text/html'),
            $this->mp4()->size(81921),
            UploadedFile::fake()->createWithContent('reel.mp4', '<svg></svg>'),
            $this->mp4(handler: 'soun'),
            $this->mp4(truncated: true),
        ] as $invalid) {
            $this->put($route, [...self::FIELDS, 'showreel_upload' => $invalid])->assertInvalid('showreel_upload');
        }

        $this->put($route, [...self::FIELDS, 'showreel' => '/storage/showreels/'.Str::random(40).'.mp4'])
            ->assertInvalid('showreel');
        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4(), 'showreel' => $current])
            ->assertInvalid('showreel_upload');
        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4(), 'remove_showreel' => '1'])
            ->assertInvalid('remove_showreel');
        $this->assertSame($current, Setting::current()->showreel);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_a_failed_settings_save_removes_only_the_new_upload(): void
    {
        $route = route('admin.settings.update');
        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4()])->assertValid();
        $original = Setting::current()->showreel;
        Setting::saving(static function (): void {
            throw ValidationException::withMessages(['brand' => 'Opslaan mislukt.']);
        });

        $this->put($route, [...self::FIELDS, 'showreel_upload' => $this->mp4()])->assertInvalid('brand');
        $this->assertSame($original, Setting::current()->showreel);
        Storage::disk('public')->assertCount('showreels', 1)->assertExists(Str::after($original, '/storage/'));
    }

    private function mp4(string $name = 'reel.mp4', string $handler = 'vide', bool $truncated = false): UploadedFile
    {
        $box = fn (string $type, string $payload): string => pack('N', strlen($payload) + 8).$type.$payload;
        $file = $box('ftyp', "isom\0\0\0\0isommp42")
            .$box('moov', $box('trak', $box('mdia', $box('hdlr', str_repeat("\0", 8).$handler))))
            .$box('mdat', str_repeat("\0", 128));

        return UploadedFile::fake()->createWithContent($name, $truncated ? substr($file, 0, -1) : $file)
            ->mimeType('video/mp4');
    }
}
