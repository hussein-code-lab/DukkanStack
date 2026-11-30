<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register module-specific service providers automatically.
     */
    public function register(): void
    {
        foreach ($this->discoverModuleDirectories() as $moduleDirectory) {
            $moduleName = basename($moduleDirectory);
            $providerClass = "DukkanStack\\Modules\\{$moduleName}\\Providers\\{$moduleName}ServiceProvider";

            if (class_exists($providerClass) && is_subclass_of($providerClass, ServiceProvider::class)) {
                $this->app->register($providerClass);
            }
        }
    }

    /**
     * Bootstrap modular migrations and API v1 routes.
     */
    public function boot(): void
    {
        $moduleDirectories = $this->discoverModuleDirectories();

        if ($moduleDirectories === []) {
            return;
        }

        $this->registerModuleMigrations($moduleDirectories);
        $this->registerModuleRoutes($moduleDirectories);
    }

    /**
     * Discover all module directories sorted alphabetically.
     *
     * @return list<string>
     */
    protected function discoverModuleDirectories(): array
    {
        $modulesPath = $this->modulesBasePath();

        if (! is_dir($modulesPath)) {
            return [];
        }

        $directories = glob($modulesPath.'/*', GLOB_ONLYDIR);

        if ($directories === false) {
            return [];
        }

        sort($directories);

        return $directories;
    }

    /**
     * Register database migration directories for all discovered modules.
     *
     * @param  list<string>  $moduleDirectories
     */
    protected function registerModuleMigrations(array $moduleDirectories): void
    {
        $migrationPaths = [];

        foreach ($moduleDirectories as $moduleDirectory) {
            $migrationPath = $moduleDirectory.'/Database/Migrations';

            if (is_dir($migrationPath)) {
                $migrationPaths[] = $migrationPath;
            }
        }

        if ($migrationPaths !== []) {
            $this->loadMigrationsFrom($migrationPaths);
        }
    }

    /**
     * Register API v1 routes for all discovered modules unless routes are cached.
     *
     * @param  list<string>  $moduleDirectories
     */
    protected function registerModuleRoutes(array $moduleDirectories): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        foreach ($moduleDirectories as $moduleDirectory) {
            $apiRoutesFile = $moduleDirectory.'/Routes/api.php';

            if (is_file($apiRoutesFile)) {
                Route::prefix('api/v1')
                    ->middleware('api')
                    ->group($apiRoutesFile);
            }
        }
    }

    /**
     * Resolve the root path containing domain modules.
     */
    protected function modulesBasePath(): string
    {
        $configuredPath = config('modules.path');

        return is_string($configuredPath) && $configuredPath !== ''
            ? $configuredPath
            : $this->app->basePath('src/Modules');
    }
}
