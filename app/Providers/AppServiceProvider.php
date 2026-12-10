<?php

namespace App\Providers;

use App\Models\CampusCase;
use App\Models\SiteSetting;
use App\Policies\CampusCasePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(CampusCase::class, CampusCasePolicy::class);

        View::composer('*', function ($view) {
            if (! $view->offsetExists('siteSettings')) {
                $view->with('siteSettings', SiteSetting::allSettings());
            }
        });
    }
}
