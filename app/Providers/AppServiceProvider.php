<?php

namespace App\Providers;

use App\Support\Jejak;
use App\Support\Setelan;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Setelan::class);
    }

    public function boot(): void
    {
        TrustProxies::at(config('admintel.proxy'));
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Sama dengan driver "database", tetapi tanpa container: IP dan User-Agent pemohon tidak ikut disimpan.
        Session::extend('admintel', fn () => new DatabaseSessionHandler(DB::connection(), 'sessions', (int) config('session.lifetime')));

        // Batas per nomor identitas ditegakkan SINDEN (supaya petugas bisa membukanya); di sini cukup per IP.
        RateLimiter::for('masuk', fn (Request $r) => Limit::perMinutes(15, 30)->by('masuk:' . Jejak::sidik($r->ip())));
        RateLimiter::for('chat', fn (Request $r) => Limit::perMinute(20)->by('chat:' . Jejak::sidik($r->ip())));
        RateLimiter::for('kirim', fn (Request $r) => Limit::perMinute(10)->by('kirim:' . Jejak::sidik($r->ip())));
    }
}
