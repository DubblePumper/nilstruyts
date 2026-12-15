<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-portfolio', static fn (User $user): bool => $user->is_admin);

        RateLimiter::for('admin-login', static function (Request $request): array {
            $email = $request->input('email');
            $account = hash('sha256', is_string($email) ? mb_strtolower($email) : '');

            return [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perMinutes(5, 6)->by('account:'.$account),
            ];
        });
    }
}
