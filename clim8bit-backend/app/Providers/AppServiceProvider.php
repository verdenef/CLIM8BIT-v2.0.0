<?php

namespace App\Providers;

use App\Auth\RepositoryUserProvider;
use App\Repositories\CloudSynced\CloudSyncedFavoriteRepository;
use App\Repositories\CloudSynced\CloudSyncedRecentSearchRepository;
use App\Repositories\CloudSynced\CloudSyncedUserRepository;
use App\Repositories\Contracts\FavoriteRepository;
use App\Repositories\Contracts\RecentSearchRepository;
use App\Repositories\Contracts\UserRepository;
use App\Repositories\Eloquent\EloquentFavoriteRepository;
use App\Repositories\Eloquent\EloquentRecentSearchRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Services\FirebaseService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FirebaseService::class);

        $this->bindRepository(UserRepository::class, EloquentUserRepository::class, CloudSyncedUserRepository::class);
        $this->bindRepository(FavoriteRepository::class, EloquentFavoriteRepository::class, CloudSyncedFavoriteRepository::class);
        $this->bindRepository(RecentSearchRepository::class, EloquentRecentSearchRepository::class, CloudSyncedRecentSearchRepository::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Auth::provider('repository', fn ($app, array $config) => new RepositoryUserProvider($app['hash'], $config['model']));

        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('weather', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Serverless instances start with an empty database file.
        if (config('database.auto_migrate') && ! Schema::hasTable('users')) {
            Artisan::call('migrate', ['--force' => true]);
        }
    }

    /** Uses the plain database repository, wrapped with Firestore sync when Firestore is configured. */
    private function bindRepository(string $contract, string $local, string $synced): void
    {
        $this->app->singleton($contract, function ($app) use ($local, $synced) {
            $firebase = $app->make(FirebaseService::class);

            return $firebase->isConfigured()
                ? new $synced($app->make($local), $firebase)
                : $app->make($local);
        });
    }
}
