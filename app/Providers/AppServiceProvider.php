<?php

namespace App\Providers;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer(['home', 'bundles', 'bundle', 'poem', 'contact', 'privacy', 'about', 'errors.404'], function ($view) {
            $view->with('settings', SiteSetting::query()->pluck('value', 'key')->all());
        });
    }
}
