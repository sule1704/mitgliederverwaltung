<?php

namespace App\Providers;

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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('administer', fn (User $user): bool => $user->isAdministrator());
        Gate::define('mitglieder-sehen', fn (User $user): bool => $user->canViewMembers());
        Gate::define('mitglieder-bearbeiten', fn (User $user): bool => $user->canEditMembers());
        Gate::define('bestellungen-verwalten', fn (User $user): bool => $user->canCancelOrders());
        Gate::define('stornieren', fn (User $user): bool => $user->canCancelOrders());
    }
}
