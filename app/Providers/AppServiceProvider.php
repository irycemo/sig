<?php

namespace App\Providers;

use App\Models\Capa;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Illuminate\Support\Facades\URL;
use Illuminate\Database\Eloquent\Model;
use App\Models\Feature;
use App\Models\User;
use App\Policies\CapaPolicy;
use App\Policies\FeaturePolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Capa::class, CapaPolicy::class);
        Gate::policy(Feature::class, FeaturePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip());
        });

        Model::shouldBeStrict();

        if(app()->isProduction()){

            URL::forceScheme('https');

            Livewire::setScriptRoute(function ($handle) {
                return Route::get('/sig/public/vendor/livewire/livewire.js', $handle);
            });

            Livewire::setUpdateRoute(function ($handle) {
                return Route::post('/sig/livewire/update', $handle)->name('custom_update');
            });

        }

        if(app()->environment('staging')){

            Livewire::setScriptRoute(function ($handle) {
                return Route::get('/sig/public/vendor/livewire/livewire.js', $handle);
            });

            Livewire::setUpdateRoute(function ($handle) {
                return Route::post('/sig/livewire/update', $handle)->name('custom_update');
            });

        }

    }
}
