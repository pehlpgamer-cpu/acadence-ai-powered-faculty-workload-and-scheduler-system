<?php

namespace App\Providers;

use App\Models\Building;
use App\Models\User;
use App\Policies\Api\V1\BuildingPolicy;
use App\Policies\Api\V1\UserPolicy;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
        //     $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
        //     $this->app->register(TelescopeServiceProvider::class);
        // }

        // Scramble::ignoreDefaultRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(
            static fn (User $user, string $ability, array $arguments = []): ?bool => $user->passesPermissionCheck($ability, $arguments) ?: null
        );

        Gate::policy(Building::class, BuildingPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
