<?php

namespace App\Providers;

use App\Repositories\Contracts\UserRepositoryContract;
use App\Repositories\UserRepository;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        # User Repository
        $this->app->singleton(UserRepositoryContract::class, function ($app) {
            return $app->make(UserRepository::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadHelpers();

        // Departments sit in the ACL menu but have no permissions of their own in the database
        Gate::define('access_departments', fn (User $user) => $user->canAny(['manage_users', 'manage_roles', 'manage_permissions']));
    }

    protected function loadHelpers()
    {
        foreach (glob(__DIR__ . '/../Helpers/*.php') as $filename) {
            require_once $filename;
        }
    }
}
