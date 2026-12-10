<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPermissions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use Spatie\Tags\Tag;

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
        Gate::policy(User::class, UserPermissions::class);

        Paginator::useBootstrapFive();

        View::composer('layouts.app', function (ViewInstance $view): void {
            if (! array_key_exists('categories', $view->getData())) {
                $view->with('categories', Tag::get());
            }
        });
    }
}
