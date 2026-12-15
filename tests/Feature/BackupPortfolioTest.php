<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Phar;
use PharData;
use Tests\TestCase;

class BackupPortfolioTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'backup_fixture',
            'database.connections.backup_fixture' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        Storage::fake('local');
        Storage::set('public', Storage::fake('backup-media'));
    }

    public function test_a_private_archive_restores_the_database_and_public_uploads(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $message = ContactMessage::factory()->create();
        $local = Storage::disk('local');
        $local->put('private.txt', 'Niet mee archiveren');
        Storage::disk('public')->put('uploads/foto.webp', 'beeld');
        Storage::disk('public')->put('.gitignore', '*');

        $this->artisan('portfolio:backup')->assertSuccessful();

        $archives = $local->files('backups');
        $this->assertCount(1, $archives);
        $this->assertStringEndsWith('.zip', $archives[0]);
        Storage::disk('public')->assertMissing($archives[0]);

        $zip = new PharData($local->path($archives[0]));
        $this->assertTrue($zip->isFileFormat(Phar::ZIP));
        $this->assertCount(2, $zip);
        $this->assertTrue($zip->extractTo($local->path('restore')));
        unset($zip);
        $this->assertSame('beeld', $local->get('restore/storage/app/public/uploads/foto.webp'));

        config(['database.connections.restored' => [
            'driver' => 'sqlite',
            'database' => $local->path('restore/database/database.sqlite'),
        ]]);
        $this->assertSame('ok', DB::connection('restored')->scalar('PRAGMA integrity_check'));
        $this->assertSame($message->message, ContactMessage::on('restored')->findOrFail($message->id)->message);
        DB::purge('restored');
    }

    public function test_only_expired_portfolio_archives_are_removed_and_repeat_runs_are_safe(): void
    {
        $this->freezeTime();
        $local = Storage::disk('local');
        $expired = 'backups/portfolio-20260401-021500-12345678abcdef00.zip';
        $unrelated = 'backups/portfolio-oud.zip';
        foreach ([$expired, $unrelated] as $file) {
            $local->put($file, 'archief');
            touch($local->path($file), now()->subDays(8)->timestamp);
        }

        $this->artisan('portfolio:backup')->assertSuccessful();
        $this->artisan('portfolio:backup')->assertSuccessful();

        $local->assertMissing($expired);
        $local->assertExists($unrelated);
        $this->assertCount(3, $local->files('backups'));
    }

    public function test_an_unsupported_database_does_not_replace_or_prune_existing_backups(): void
    {
        $local = Storage::disk('local');
        $archive = 'backups/portfolio-20260401-021500-12345678abcdef00.zip';
        $local->put($archive, 'archief');
        touch($local->path($archive), now()->subDays(8)->timestamp);
        config(['database.default' => 'mysql']);

        $this->artisan('portfolio:backup')->assertFailed();

        $this->assertSame([$archive], $local->files('backups'));
    }

    public function test_a_failed_sqlite_snapshot_leaves_no_partial_files(): void
    {
        DB::beginTransaction();
        try {
            $this->assertThrows(fn () => Artisan::call('portfolio:backup'), QueryException::class, 'VACUUM');
        } finally {
            DB::rollBack();
        }

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }
}
