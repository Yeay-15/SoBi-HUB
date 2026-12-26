<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limiter bernama: tiap rute punya hitungan sendiri per pengguna.
        // (throttle:N,M polos memakai satu kunci per pengguna untuk SEMUA rute,
        // sehingga pratinjau + konfirmasi saling memakan jatah.)
        foreach (
            [
                'backup' => 3,
                'restore-preview' => 6,
                'restore-confirm' => 3,
                'import-preview' => 20,
                'import-store' => 10,
            ] as $name => $perMinute
        ) {
            RateLimiter::for($name, fn(Request $r) => Limit::perMinute($perMinute)
                ->by($name . '|' . ($r->user()?->getAuthIdentifier() ?? $r->ip())));
        }
    }
}
