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
use App\Services\Implementations\BrevoServiceImplement;
use App\Services\Interfaces\BrevoServiceInterface;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            BrevoServiceInterface::class,
            BrevoServiceImplement::class
        );
    }
    

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tokens  client_credentials: 1 hora
        Passport::tokensExpireIn(now()->addHour());

        // Tokens personales de usuarios: se mantienen 1 año
        Passport::personalAccessTokensExpireIn(now()->addWeek());

        // Registrar el observador para cada modelo
        User::observe(GlobalObserver::class);
        MenuGroup::observe(GlobalObserver::class);
        PermissionsGroup::observe(GlobalObserver::class);
        Permission::observe(GlobalObserver::class);
        Role::observe(GlobalObserver::class);
        Third::observe(GlobalObserver::class);
    }
}
