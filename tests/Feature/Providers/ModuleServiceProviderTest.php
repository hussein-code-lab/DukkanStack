<?php

declare(strict_types=1);

use App\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->tempModulesPath = sys_get_temp_dir().'/dukkanstack_modules_'.uniqid('', true);
    File::makeDirectory($this->tempModulesPath, 0775, true);
});

afterEach(function (): void {
    if (isset($this->tempModulesPath) && File::isDirectory($this->tempModulesPath)) {
        File::deleteDirectory($this->tempModulesPath);
    }

    config(['modules.path' => null]);
});

test('registers default domain module migration directories on application boot', function (): void {
    $registeredPaths = app('migrator')->paths();

    $expectedModules = [
        'Identity',
        'Catalog',
        'Inventory',
        'Cart',
        'Order',
        'Payment',
        'Shipping',
    ];

    foreach ($expectedModules as $module) {
        expect($registeredPaths)->toContain(base_path("src/Modules/{$module}/Database/Migrations"));
    }
});

test('loads module api routes under api/v1 prefix with api middleware', function (): void {
    $alphaRoutesDir = $this->tempModulesPath.'/Alpha/Routes';
    $alphaMigrationsDir = $this->tempModulesPath.'/Alpha/Database/Migrations';
    File::makeDirectory($alphaRoutesDir, 0775, true);
    File::makeDirectory($alphaMigrationsDir, 0775, true);

    File::put(
        $alphaRoutesDir.'/api.php',
        <<<'PHP'
        <?php

        declare(strict_types=1);

        use Illuminate\Support\Facades\Route;

        Route::get('/alpha-health', static fn (): array => ['module' => 'Alpha', 'status' => 'ok'])
            ->name('alpha.health');
        PHP
    );

    config(['modules.path' => $this->tempModulesPath]);

    $provider = new ModuleServiceProvider(app());
    $provider->boot();
    Route::getRoutes()->refreshNameLookups();

    $response = $this->getJson('/api/v1/alpha-health');

    $response->assertOk()
        ->assertExactJson([
            'module' => 'Alpha',
            'status' => 'ok',
        ]);

    $route = Route::getRoutes()->getByName('alpha.health');
    expect($route)->not->toBeNull()
        ->and($route?->gatherMiddleware())->toContain('api')
        ->and(app('migrator')->paths())->toContain($alphaMigrationsDir);
});

test('handles missing module directories or modules without routes gracefully', function (): void {
    File::makeDirectory($this->tempModulesPath.'/EmptyModule', 0775, true);

    config(['modules.path' => $this->tempModulesPath]);
    (new ModuleServiceProvider(app()))->boot();

    config(['modules.path' => $this->tempModulesPath.'/non-existent']);
    (new ModuleServiceProvider(app()))->boot();

    expect(true)->toBeTrue();
});
