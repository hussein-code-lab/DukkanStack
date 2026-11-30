<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Providers;

use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Identity\Services\IdentityService;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdentityContract::class, IdentityService::class);
    }
}
