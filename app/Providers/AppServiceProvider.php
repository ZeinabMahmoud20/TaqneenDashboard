<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach (['upload', 'manual_entry', 'view_sensitive', 'manage_users', 'export'] as $ability) {
            Gate::define($ability, fn (User $u) => $u->hasAbility($ability));
        }
    }
}
