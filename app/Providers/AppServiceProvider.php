<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\View\Composers\StorefrontLayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('viewApiDocs', static fn (?User $user = null): bool => ! app()->isProduction());

        View::composer('components.storefront.layout', StorefrontLayoutComposer::class);
    }
}
