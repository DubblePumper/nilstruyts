<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetupPortfolio extends Command
{
    protected $signature = 'portfolio:setup {--admin : Maak bij de eerste start een beheerder aan}';

    protected $description = 'Bereid een lokale installatie voor met behoud van bestaande gegevens';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('Deze opdracht is alleen bedoeld voor lokale installatie.');

            return self::FAILURE;
        }
        if (! config('app.key') && $this->call('key:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }
        if ($this->call('migrate', ['--seed' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if (! is_dir(public_path('storage'))) {
            if ($this->call('storage:link') !== self::SUCCESS || ! is_dir(public_path('storage'))) {
                $this->error('De koppeling met de openbare afbeeldingsmap ontbreekt.');

                return self::FAILURE;
            }
        }
        if ($this->option('admin') && ! User::where('is_admin', true)->exists()) {
            return $this->call('portfolio:admin');
        }

        return self::SUCCESS;
    }
}
