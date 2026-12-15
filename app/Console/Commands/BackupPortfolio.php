<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Phar;
use PharData;

#[Signature('portfolio:backup')]
#[Description('Bewaar een lokale reservekopie van de SQLite-database en alle uploads.')]
class BackupPortfolio extends Command
{
    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('Deze back-up vereist SQLite. Gebruik voor andere databases de back-up van je host.');

            return self::FAILURE;
        }

        $local = Storage::disk('local');
        $files = $local->getDriver();
        $files->createDirectory('backups', ['visibility' => 'private']);
        $name = 'backups/portfolio-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(8));

        try {
            $snapshot = $local->path($name.'.sqlite');
            DB::statement('VACUUM INTO ?', [$snapshot]);
            $this->archive($snapshot, $local->path($name.'.part.zip'));
            $files->setVisibility($name.'.part.zip', 'private');
            $files->move($name.'.part.zip', $name.'.zip');
        } finally {
            $files->delete($name.'.sqlite');
            $files->delete($name.'.part.zip');
        }

        $cutoff = now()->subDays(7)->timestamp;
        foreach ($local->files('backups') as $path) {
            if (preg_match('~\Abackups/portfolio-\d{8}-\d{6}-[a-f0-9]{16}\.zip\z~', $path)
                && $local->lastModified($path) < $cutoff) {
                $files->delete($path);
            }
        }

        $this->info('Reservekopie bewaard in storage/app/private/'.$name.'.zip');

        return self::SUCCESS;
    }

    private function archive(string $snapshot, string $destination): void
    {
        $zip = new PharData($destination, format: Phar::ZIP);
        $zip->startBuffering();
        $zip->addFile($snapshot, 'database/database.sqlite');

        $uploads = Storage::disk('public');
        foreach ($uploads->getDriver()->listContents('', true) as $entry) {
            if (! $entry->isFile() || str_starts_with(basename($entry->path()), '.')) {
                continue;
            }
            $zip->addFile($uploads->path($entry->path()), 'storage/app/public/'.$entry->path());
        }

        $zip->stopBuffering();
    }
}
