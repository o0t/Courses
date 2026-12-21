<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Policies\UserPermissions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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

        // Server logs hold paths and internals: admins only, and never in the public demo where anyone can sign in as admin.
        Gate::define('viewLogViewer', fn (?User $user): bool => $user?->hasRole('admin') === true && ! config('app.demo_accounts'));

        Paginator::useBootstrapFive();

        // Behind Cloudflare or another proxy the app is reached over plain HTTP; keep every link and redirect on HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->applyPlatformSettings();

        View::composer(['layouts.app', 'search.index'], function (ViewInstance $view): void {
            if (! array_key_exists('categories', $view->getData())) {
                $view->with('categories', Tag::get());
            }
        });
    }

    /**
     * Lets settings saved by the admin override the .env defaults. Skipped while the settings table does not exist yet.
     */
    private function applyPlatformSettings(): void
    {
        try {
            $demoAccounts = Setting::get('demo_accounts');
        } catch (\Throwable) {
            return;
        }

        if ($demoAccounts !== null) {
            config(['app.demo_accounts' => (bool) $demoAccounts]);
        }
    }
}
