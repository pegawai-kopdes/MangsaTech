<?php

namespace App\Providers;

use App\Http\Middleware\StartWebSession;
use App\Models\EksekusiAgen;
use App\Models\Rekomendasi;
use App\Models\Tugas;
use App\Observers\NotifikasiObserver;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StartSession::class, fn ($app) => new StartWebSession(
            $app->make(SessionManager::class),
            fn () => $app->make(CacheFactory::class),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Tugas::observe(NotifikasiObserver::class);
        EksekusiAgen::observe(NotifikasiObserver::class);
        Rekomendasi::observe(NotifikasiObserver::class);

        Vite::prefetch(concurrency: 3);
    }
}
