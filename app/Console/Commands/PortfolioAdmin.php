<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PortfolioAdmin extends Command
{
    protected $signature = 'portfolio:admin {--reset : Stel een nieuw wachtwoord in voor een bestaande beheerder}';

    protected $description = 'Maak een beheerdersaccount voor de portfolio aan';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->ask('E-mailadres')));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:254'])->fails()) {
            $this->error('Vul een geldig e-mailadres in.');

            return self::FAILURE;
        }

        $admin = User::query()->where('email', $email)->first();
        if ($this->option('reset')) {
            if (! $admin?->is_admin) {
                $this->error('Geen beheerder met dit e-mailadres gevonden.');

                return self::FAILURE;
            }
        } elseif ($admin) {
            $this->error('Dit account bestaat al. Gebruik --reset voor een nieuw beheerderswachtwoord.');

            return self::FAILURE;
        } else {
            $admin = new User(['name' => 'Beheerder', 'email' => $email]);
            $admin->is_admin = true;
        }

        $this->line('Kies een unieke wachtzin van minstens 16 tekens en maximaal 72 bytes.');
        $password = (string) $this->secret('Wachtwoord', false);
        if (mb_strlen(trim($password)) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('De wachtzin voldoet niet aan de vereisten.');

            return self::FAILURE;
        }

        if (! hash_equals($password, (string) $this->secret('Herhaal het wachtwoord', false))) {
            $this->error('De wachtwoorden verschillen.');

            return self::FAILURE;
        }

        $admin->password = Hash::make($password);
        $admin->setRememberToken(Str::random(60));
        $admin->save();
        $this->info('Je kunt nu inloggen via /beheer.');

        return self::SUCCESS;
    }
}
