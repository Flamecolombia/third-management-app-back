<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\MenuGroup;
use App\Models\PermissionsGroup;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Third;
use App\Observers\GlobalObserver;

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
        // Registrar el observador para cada modelo
        User::observe(GlobalObserver::class);
        MenuGroup::observe(GlobalObserver::class);
        PermissionsGroup::observe(GlobalObserver::class);
        Permission::observe(GlobalObserver::class);
        Role::observe(GlobalObserver::class);
        Third::observe(GlobalObserver::class);
    }
}
