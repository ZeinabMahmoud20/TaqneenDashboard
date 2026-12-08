<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\DevCommands;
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

        // قراءة ملفات الإكسيل الكبيرة تتجاوز حد 128MB الافتراضي، فيتوقف العامل بصمت
        // وتظل الرفعات التالية «في الانتظار». نرفع الحد لعامل التطوير (composer dev).
        if ($this->app->runningInConsole()) {
            DevCommands::artisan('queue:listen --tries=1 --memory=1024 --timeout=900', 'queue');
        }
    }
}
