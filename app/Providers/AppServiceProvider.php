<?php

namespace App\Providers;

use App\Models\Capa;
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
    }
}
